-- Registro delle ricerche: aggregati del mese precedente (query pianificata, il 2 di ogni mese, regione EU).
-- Solo produzione, solo le ricerche fatte almeno 5 volte nel mese: le ricerche rare non restano.
-- Il dettaglio (tabelle ricerche e clic) si cancella da solo dopo 60 giorni.
DECLARE inizio DATE DEFAULT DATE_TRUNC(DATE_SUB(CURRENT_DATE('Europe/Rome'), INTERVAL 1 MONTH), MONTH);
DECLARE fine DATE DEFAULT DATE_ADD(inizio, INTERVAL 1 MONTH);

DELETE FROM `kos-ricerca.registro.aggregati_mensili` WHERE mese = inizio;

INSERT INTO `kos-ricerca.registro.aggregati_mensili`
  (mese, sito, testo, volte, senza_risultati, deboli, con_risposta, con_rinvio, clic, clic_primo)
WITH r AS (
  SELECT sito, LOWER(TRIM(testo)) AS testo, risultati, deboli, risposta, rinvio
  FROM `kos-ricerca.registro.ricerche`
  WHERE giorno >= inizio AND giorno < fine AND ambiente = 'produzione' AND testo IS NOT NULL AND pagina = 1
), c AS (
  SELECT sito, LOWER(TRIM(testo)) AS testo, COUNT(*) AS clic, COUNTIF(posizione = 1) AS clic_primo
  FROM `kos-ricerca.registro.clic`
  WHERE giorno >= inizio AND giorno < fine AND ambiente = 'produzione'
  GROUP BY 1, 2
)
SELECT inizio, r.sito, r.testo, COUNT(*), COUNTIF(r.risultati = 0), COUNTIF(r.deboli), COUNTIF(r.risposta),
       COUNTIF(r.rinvio != ''), ANY_VALUE(IFNULL(c.clic, 0)), ANY_VALUE(IFNULL(c.clic_primo, 0))
FROM r LEFT JOIN c USING (sito, testo)
GROUP BY r.sito, r.testo
HAVING COUNT(*) >= 5;
