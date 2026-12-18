PRAGMA foreign_keys = ON;

CREATE TABLE bungalow (
    id        INTEGER PRIMARY KEY,
    nom       TEXT    NOT NULL,
    capacite  INTEGER NOT NULL CHECK (capacite > 0),
    prix_base INTEGER NOT NULL CHECK (prix_base > 0)   -- en ariary, par nuit
);

-- Périodes tarifaires annuelles. Les périodes qui passent le Nouvel An
-- sont découpées en deux lignes pour permettre une recherche par plage.
CREATE TABLE saison (
    debut       TEXT PRIMARY KEY, -- MM-JJ, inclus
    fin         TEXT NOT NULL,    -- MM-JJ, inclus
    nom         TEXT NOT NULL CHECK (nom IN ('haute', 'moyenne', 'basse')),
    coefficient INTEGER NOT NULL CHECK (coefficient IN (100, 120, 150)),
    CHECK (debut <= fin)
);

INSERT INTO saison (debut, fin, nom, coefficient) VALUES
    ('01-01', '01-05', 'haute', 150),
    ('01-06', '04-30', 'basse', 100),
    ('05-01', '07-14', 'moyenne', 120),
    ('07-15', '09-15', 'haute', 150),
    ('09-16', '11-30', 'moyenne', 120),
    ('12-01', '12-14', 'basse', 100),
    ('12-15', '12-31', 'haute', 150);

-- Période de fermeture : nuits de `debut` (inclus) à `fin` (exclu).
-- `fin` est donc le premier jour où une arrivée redevient possible.
CREATE TABLE fermeture (
    id          INTEGER PRIMARY KEY,
    id_bungalow INTEGER NOT NULL REFERENCES bungalow(id),
    debut       TEXT NOT NULL,
    fin         TEXT NOT NULL,
    motif       TEXT,
    CHECK (fin > debut)
);

CREATE TABLE reservation (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    id_bungalow   INTEGER NOT NULL REFERENCES bungalow(id),
    nom_client    TEXT    NOT NULL,
    email         TEXT    NOT NULL,
    arrivee       TEXT    NOT NULL,
    depart        TEXT    NOT NULL,
    adultes       INTEGER NOT NULL CHECK (adultes >= 1),
    enfants       INTEGER NOT NULL DEFAULT 0 CHECK (enfants >= 0),
    statut        TEXT    NOT NULL DEFAULT 'CONFIRMEE' CHECK (statut IN ('CONFIRMEE','ANNULEE')),
    net           INTEGER NOT NULL,          -- nuits après remise (hors taxe)
    taxe          INTEGER NOT NULL,          -- taxe de séjour, payée sur place
    verse         INTEGER NOT NULL,          -- somme déjà versée en ligne
    penalite      INTEGER,                   -- renseignée à l'annulation
    remboursement INTEGER,                   -- renseigné à l'annulation
    cree_le       TEXT    NOT NULL,
    annulee_le    TEXT,
    CHECK (depart > arrivee)
);
CREATE INDEX idx_reservation_bungalow ON reservation(id_bungalow, arrivee, depart);

-- Défense en profondeur : aucune insertion confirmée ne peut chevaucher
-- une autre réservation confirmée du même bungalow.
CREATE TRIGGER IF NOT EXISTS reservation_sans_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
 AND EXISTS (
    SELECT 1
    FROM reservation AS existante
    WHERE existante.id_bungalow = NEW.id_bungalow
      AND existante.statut = 'CONFIRMEE'
      AND NEW.arrivee < existante.depart
      AND NEW.depart > existante.arrivee
 )
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;
