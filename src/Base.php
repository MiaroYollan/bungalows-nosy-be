<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Connexion SQLite fournie aux étudiants. */
final class Base
{
    private const RACINE = __DIR__ . '/..';

    /** Base de l'application (fichier data/bungalows.sqlite), créée avec les données de démonstration au premier appel. */
    public static function ouvrir(): PDO
    {
        $chemin = self::RACINE . '/data/bungalows.sqlite';
        $nouvelle = !file_exists($chemin);
        $db = self::connexion('sqlite:' . $chemin);
        if ($nouvelle) {
            $db->exec(file_get_contents(self::RACINE . '/schema.sql'));
            $db->exec(file_get_contents(self::RACINE . '/seed.sql'));
        } else {
            self::assurerTableSaisons($db);
        }
        self::assurerDeclencheurChevauchement($db);
        return $db;
    }

    /** Base vide en mémoire, avec le schéma seulement : sert aux tests. */
    public static function enMemoire(): PDO
    {
        $db = self::connexion('sqlite::memory:');
        $db->exec(file_get_contents(self::RACINE . '/schema.sql'));
        return $db;
    }

    private static function connexion(string $dsn): PDO
    {
        $db = new PDO($dsn);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        return $db;
    }

    /** Ajoute les périodes R5 aux bases créées avant leur ajout au schéma. */
    private static function assurerTableSaisons(PDO $db): void
    {
        $existe = $db->query(
            "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'saison'"
        )->fetchColumn();
        if ($existe !== false) {
            return;
        }

        $db->exec("CREATE TABLE saison (
            debut TEXT PRIMARY KEY,
            fin TEXT NOT NULL,
            nom TEXT NOT NULL CHECK (nom IN ('haute', 'moyenne', 'basse')),
            coefficient INTEGER NOT NULL CHECK (coefficient IN (100, 120, 150)),
            CHECK (debut <= fin)
        )");
        $db->exec("INSERT OR IGNORE INTO saison (debut, fin, nom, coefficient) VALUES
            ('01-01', '01-05', 'haute', 150),
            ('01-06', '04-30', 'basse', 100),
            ('05-01', '07-14', 'moyenne', 120),
            ('07-15', '09-15', 'haute', 150),
            ('09-16', '11-30', 'moyenne', 120),
            ('12-01', '12-14', 'basse', 100),
            ('12-15', '12-31', 'haute', 150)");
    }

    /** Installe le déclencheur dans les bases créées avant son ajout au schéma. */
    private static function assurerDeclencheurChevauchement(PDO $db): void
    {
        $existe = $db->query(
            "SELECT 1 FROM sqlite_master WHERE type = 'trigger' AND name = 'reservation_sans_chevauchement'"
        )->fetchColumn();
        if ($existe === false) {
            $sql = file_get_contents(self::RACINE . '/bonus-declencheur.sql');
            if ($sql === false) {
                throw new \RuntimeException('Impossible de lire bonus-declencheur.sql.');
            }
            $db->exec($sql);
        }
    }
}
