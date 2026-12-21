-- Modèle de page « Réservation (plein écran) » (formulaire de la plateforme, sans menu).
-- La colonne `template` n'acceptait qu'une liste fixe (home, page, blog-list, portfolio) :
-- elle devient un texte libre, ce qui autorise aussi « service » et « reservation ».
-- Sans risque : les pages existantes gardent leur modèle. Peut être relancé.
ALTER TABLE kn_pages MODIFY `template` VARCHAR(30) NOT NULL DEFAULT 'page';
