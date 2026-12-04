<?php
/** Försiktig återhämtning av redan slutförda journalförda transaktioner. */
declare(strict_types=1);

namespace TDL\Support;

final class Sjalvlakning
{
    /**
     * Tar bara bort en kvarglömd journal om ALLA dess data och historik redan
     * finns exakt på plats. Spelar aldrig upp gamla data och ändrar inget saldo.
     * Flera, skadade eller osäkra journaler lämnas för manuell granskning.
     */
    public static function slutfardigJournal(): bool
    {
        return Las::under(static function (): bool {
            $journaler = Las::oppnaJournaler();
            if ($journaler === []) return true;
            if (count($journaler) !== 1) return false;
            $fil = $journaler[0];
            if (is_link($fil) || !is_file($fil) || !is_readable($fil)) return false;
            $storlek = @filesize($fil);
            if (!is_int($storlek) || $storlek > 64 * 1024 * 1024) return false;
            $data = @file_get_contents($fil);
            if (!is_string($data)) return false;
            try {
                $j = json_decode($data, true, 64, JSON_THROW_ON_ERROR);
                if (!is_array($j) || !is_string($j['txid'] ?? null)
                    || !preg_match('/^[0-9]{14}-[a-f0-9]{8}$/D', $j['txid'])
                    || basename($fil) !== $j['txid'] . '.json'
                    || !is_array($j['nya_filer'] ?? null)
                    || !is_array($j['historik_poster'] ?? null)
                    || ($j['nya_filer'] === [] && $j['historik_poster'] === [])) return false;
                foreach ($j['nya_filer'] as $nyckel => $innehall) {
                    if (!is_string($nyckel) || !isset(Json::FILER[$nyckel]) || $nyckel === 'historik'
                        || !is_array($innehall) || ($innehall['fil'] ?? null) !== $nyckel
                        || !is_array($innehall['poster'] ?? null)) return false;
                    $sokvag = Json::sokvag($nyckel);
                    if (is_link($sokvag) || !is_file($sokvag) || Json::las($nyckel) !== $innehall) return false;
                }
                if (is_link(Json::sokvag('historik'))) return false;
                $historik = Json::las('historik');
                if (Historik::verifiera($historik) !== []) return false;
                $funna = array_values(array_filter($historik['poster'],
                    static fn ($p) => is_array($p) && ($p['txid'] ?? null) === $j['txid']));
                if (count($funna) !== count($j['historik_poster'])) return false;
                foreach ($j['historik_poster'] as $i => $post) {
                    if (!is_array($post)) return false;
                    foreach ($post as $key => $value) {
                        if (!array_key_exists($key, $funna[$i]) || $funna[$i][$key] !== $value) return false;
                    }
                }
                // Radera endast när allt redan är slutfört och kontrollerat.
                return @unlink($fil);
            } catch (\Throwable $e) {
                return false;
            }
        });
    }
}
