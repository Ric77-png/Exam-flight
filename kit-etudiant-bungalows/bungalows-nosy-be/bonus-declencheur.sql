
CREATE TRIGGER IF NOT EXISTS reservation_sans_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
AND EXISTS (
    SELECT 1
    FROM reservation r
    WHERE r.id_bungalow = NEW.id_bungalow
      AND r.statut = 'CONFIRMEE'
      AND NEW.arrivee < r.depart
      AND r.arrivee < NEW.depart
)
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;
