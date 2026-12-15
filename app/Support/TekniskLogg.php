<?php
/** Avgränsad teknisk logg; inga felmeddelanden, anrop, PIN eller sessionsdata lagras. */
declare(strict_types=1);
namespace TDL\Support;

final class TekniskLogg
{
    /** Serialisera loggning, rotation och ändring av den aktiva listan. */
    private static function last(callable $fn): mixed
    {
        if (is_link(TDL_LOGG) || !is_dir(TDL_LOGG)) throw new AppFel('Loggkatalogen är inte tillgänglig.', 503);
        $fil = TDL_LOGG . '/teknisk.lock';
        if (is_link($fil)) throw new AppFel('Logglåset är en symbolisk länk.', 503);
        $f = @fopen($fil, 'c+');
        if ($f === false) throw new AppFel('Logglåset kunde inte öppnas.', 503);
        @chmod($fil, 0600);
        try {
            if (!flock($f, LOCK_EX)) throw new AppFel('Loggen kunde inte låsas.', 503);
            return $fn();
        } finally { @flock($f, LOCK_UN); fclose($f); }
    }

    /** Rotera endast våra två egna loggar, under samma lås som skrivningen. */
    private static function rotera(string $namn, int $nu): void
    {
        if (!in_array($namn, ['app.log', 'fel.log'], true)) throw new AppFel('Okänt loggnamn.');
        $fil = TDL_LOGG . '/' . $namn;
        if (is_link($fil)) throw new AppFel('Loggfilen är en symbolisk länk.', 503);
        if (!is_file($fil)) return;
        clearstatcache(true, $fil);
        $tid = filemtime($fil);
        if ($tid === false || gmdate('Ymd', $tid) >= gmdate('Ymd', $nu)) return;
        // Hitta ett ledigt logrotate-kompatibelt namn utan att skriva över arkiv.
        for ($i = 0; $i < 100; $i++) {
            $arkiv = $fil . '-' . gmdate('YmdHis', $tid + $i);
            if (file_exists($arkiv) || is_link($arkiv)) continue;
            if (!@rename($fil, $arkiv)) throw new AppFel('Loggarkivering misslyckades.', 503);
            return;
        }
        throw new AppFel('Ingen ledig sökväg för loggarkivet.', 503);
    }

    private static function rad(string $namn, array $data, int $nu): void
    {
        self::rotera($namn, $nu);
        $fil = TDL_LOGG . '/' . $namn;
        if (is_link($fil)) throw new AppFel('Loggfilen är en symbolisk länk.', 503);
        $rad = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
        if (@file_put_contents($fil, $rad, FILE_APPEND) !== strlen($rad)) throw new AppFel('Loggen kunde inte skrivas.', 503);
        @chmod($fil, 0600);
    }

    private static function lasAktiva(): array
    {
        $fil = TDL_LOGG . '/aktiva-fel.json';
        if (is_link($fil)) throw new AppFel('Fellistan är en symbolisk länk.', 503);
        if (!file_exists($fil)) return [];
        $raw = @file_get_contents($fil);
        if (!is_string($raw) || strlen($raw) > 5 * 1024 * 1024) throw new AppFel('Fellistan kunde inte läsas.', 503);
        $data = json_decode($raw, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) throw new AppFel('Fellistan är skadad och har inte ändrats.', 503);
        foreach ($data as $id => $post) {
            if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D', $id) || !is_array($post)
                || ($post['id'] ?? null) !== $id || !in_array($post['typ'] ?? null, ['Tekniskt undantag', 'Serverfel'], true)
                || !is_string($post['forst'] ?? null) || !is_string($post['senast'] ?? null)
                || !is_string($post['referens'] ?? null) || !preg_match('/^[a-zA-Z0-9-]{1,64}$/D', $post['referens'])
                || !is_int($post['antal'] ?? null) || $post['antal'] < 1) {
                throw new AppFel('Fellistan är skadad och har inte ändrats.', 503);
            }
        }
        return $data;
    }

    private static function sparaAktiva(array $lista): void
    {
        $mal = TDL_LOGG . '/aktiva-fel.json';
        if (is_link($mal)) throw new AppFel('Fellistan är en symbolisk länk.', 503);
        $tmp = tempnam(TDL_LOGG, 'fel-');
        if ($tmp === false) throw new AppFel('Fellistan kunde inte sparas.', 503);
        try {
            @chmod($tmp, 0600);
            $data = json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if (file_put_contents($tmp, $data) !== strlen($data) || !@rename($tmp, $mal)) throw new AppFel('Fellistan kunde inte sparas.', 503);
        } finally { if (is_file($tmp)) @unlink($tmp); }
    }

    /** Endast bestämda feltyper; signaturen hashas och lagras aldrig i klartext. */
    public static function fel(string $typ, string $signatur, string $referens, ?int $nu = null): void
    {
        if (!in_array($typ, ['Tekniskt undantag', 'Serverfel'], true)) throw new AppFel('Okänd feltyp.');
        if (!preg_match('/^[a-zA-Z0-9-]{1,64}$/D', $referens)) throw new AppFel('Ogiltig felreferens.');
        $nu ??= time(); $id = substr(hash('sha256', $typ . "\0" . $signatur), 0, 32);
        self::last(static function () use ($typ, $referens, $nu, $id): void {
            $lista = self::lasAktiva(); $tid = gmdate('c', $nu);
            $post = $lista[$id] ?? ['id' => $id, 'typ' => $typ, 'forst' => $tid, 'antal' => 0];
            $post['senast'] = $tid; $post['referens'] = $referens; $post['antal'] = (int) $post['antal'] + 1;
            self::rad('fel.log', ['tid'=>$tid, 'handelse'=>'fel', 'id'=>$id, 'typ'=>$typ, 'referens'=>$referens], $nu);
            $lista[$id] = $post; self::sparaAktiva($lista);
        });
    }

    /** Begränsat tekniskt händelsespår, inte en logg över lagertransaktioner. */
    public static function anrop(int $status, ?int $nu = null): void
    {
        $nu ??= time();
        self::last(static function () use ($status, $nu): void {
            self::rad('app.log', ['tid'=>gmdate('c', $nu), 'handelse'=>'webbanrop', 'status'=>$status], $nu);
        });
    }

    /** Samla endast appens egna tekniska loggar. Aldrig tyst avkortning. */
    public static function forKopiering(): string
    {
        return self::last(static function (): string {
            $namn = [];
            foreach (new \DirectoryIterator(TDL_LOGG) as $fil) {
                $n = $fil->getFilename();
                if (!preg_match('/^(?:(?:app|fel)\.log(?:[.-][0-9]{1,14})?(?:\.gz)?|aktiva-fel\.json)$/D', $n)) continue;
                if ($fil->isLink() || !$fil->isFile()) throw new AppFel('En loggfil är inte en vanlig fil. Ingen kopia skapades.', 503);
                $namn[] = $n;
            }
            sort($namn, SORT_STRING);
            if (count($namn) > 200) throw new AppFel('För många loggfiler för kopiering. Ingen kopia skapades.', 503);
            $max = 10 * 1024 * 1024;
            $ut = '';
            foreach ($namn as $n) {
                $fil = TDL_LOGG . '/' . $n;
                $gzip = str_ends_with($n, '.gz');
                if (is_link($fil) || !is_file($fil) || !is_readable($fil)) throw new AppFel('En loggfil kunde inte läsas. Ingen kopia skapades.', 503);
                if ($gzip && !function_exists('gzdecode')) throw new AppFel('Komprimerade loggar kan inte läsas på servern. Ingen kopia skapades.', 503);
                $f = @fopen($fil, 'rb');
                if ($f === false) throw new AppFel('En loggfil kunde inte öppnas. Ingen kopia skapades.', 503);
                try {
                    $raw = stream_get_contents($f, $max + 1);
                    if ($raw === false || !feof($f)) throw new AppFel('En loggfil kunde inte läsas fullständigt eller är större än 10 MB.', 503);
                } finally { fclose($f); }
                if (strlen($raw) > $max) throw new AppFel('Loggarna är större än 10 MB. Ingen kopia skapades; hämta loggarna från servern.', 503);
                $text = $gzip ? @gzdecode($raw, $max + 1) : $raw;
                if (!is_string($text)) throw new AppFel('Ett komprimerat loggarkiv är skadat eller för stort. Ingen kopia skapades.', 503);
                if (strlen($ut) + strlen($text) > $max) throw new AppFel('Loggarna är större än 10 MB. Ingen kopia skapades; hämta loggarna från servern.', 503);
                if (!mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0")) throw new AppFel('En loggfil innehåller ogiltig text. Ingen kopia skapades.', 503);
                $ut .= "=== " . $n . " ===\n" . $text . "\n";
                if (strlen($ut) > $max) throw new AppFel('Loggarna är större än 10 MB. Ingen kopia skapades; hämta loggarna från servern.', 503);
            }
            return $ut === '' ? 'Inga tekniska loggfiler finns.' : $ut;
        });
    }

    public static function lista(): array
    {
        return self::last(static function (): array { return self::lasAktiva(); });
    }

    public static function version(array $post): string
    {
        return hash('sha256', json_encode($post, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    public static function atgarda(string $id, string $version, string $av = ''): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $id) || !preg_match('/^[a-f0-9]{64}$/D', $version)
            || ($av !== '' && !preg_match('/^[A-Z0-9]{1,40}$/D', $av))) throw new AppFel('Ogiltig felpost.');
        self::last(static function () use ($id, $version, $av): void {
            $lista = self::lasAktiva();
            if (!isset($lista[$id]) || !is_array($lista[$id]) || !hash_equals(self::version($lista[$id]), $version)) throw new AppFel('Felposten har ändrats. Ladda om sidan.');
            $nu = time();
            self::rad('fel.log', ['tid'=>gmdate('c', $nu), 'handelse'=>'atgardad', 'id'=>$id, 'av'=>$av], $nu);
            unset($lista[$id]); self::sparaAktiva($lista);
        });
    }

    /** Kan köras via cron och är säker även när webbappen inte används. */
    public static function arkivera(?int $nu = null): void
    {
        $nu ??= time();
        self::last(static function () use ($nu): void { self::rotera('app.log', $nu); self::rotera('fel.log', $nu); });
    }
}
