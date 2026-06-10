DROP FUNCTION IF EXISTS normalize_adresse;

DELIMITER $$

CREATE FUNCTION normalize_adresse(ad TEXT)
RETURNS TEXT
DETERMINISTIC
BEGIN
    DECLARE result TEXT;

    SET result = LOWER(ad);

    SET result = REPLACE(result, 'é', 'e');
    SET result = REPLACE(result, 'è', 'e');
    SET result = REPLACE(result, 'ê', 'e');
    SET result = REPLACE(result, 'ë', 'e');
    SET result = REPLACE(result, 'à', 'a');
    SET result = REPLACE(result, 'â', 'a');
    SET result = REPLACE(result, 'ä', 'a');
    SET result = REPLACE(result, 'î', 'i');
    SET result = REPLACE(result, 'ï', 'i');
    SET result = REPLACE(result, 'ô', 'o');
    SET result = REPLACE(result, 'ö', 'o');
    SET result = REPLACE(result, 'û', 'u');
    SET result = REPLACE(result, 'ù', 'u');
    SET result = REPLACE(result, 'ü', 'u');
    SET result = REPLACE(result, 'ç', 'c');
    SET result = REPLACE(result, 'œ', 'oe');

    SET result = REPLACE(result, ' av ', ' avenue ');
    SET result = REPLACE(result, ' bd ', ' boulevard ');
    SET result = REPLACE(result, ' r ', ' rue ');
    SET result = REPLACE(result, ' rte ', ' route ');
    SET result = REPLACE(result, ' pl ', ' place ');
    SET result = REPLACE(result, ' all ', ' allee ');

    SET result = REPLACE(result, '.', '');
    SET result = REPLACE(result, ',', '');
    SET result = REPLACE(result, '-', ' ');

    RETURN result;
END$$

DELIMITER ;
