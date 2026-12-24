-- HEMIP — migration : bibliothèque numérique des mémoires
-- À exécuter une seule fois sur la base tp_php :
--   mysql -uroot --default-character-set=utf8mb4 tp_php < config/migrations/2026_12_24_bibliotheque.sql

CREATE TABLE `memoire` (
  `id_memoire` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titre` VARCHAR(255) NOT NULL,
  `auteur` VARCHAR(150) NOT NULL,
  -- NULL = « Autre filière »
  `id_filiere` INT(11) DEFAULT NULL,
  `annee_academique` CHAR(9) NOT NULL,
  `directeur` VARCHAR(150) DEFAULT NULL,
  `resume` TEXT NOT NULL,
  `mots_cles` VARCHAR(500) DEFAULT NULL,
  -- chemin relatif dans config/storage/ (dossier fermé au web, lu via lire_memoire.php)
  `fichier_pdf` VARCHAR(255) NOT NULL,
  `taille_pdf` INT UNSIGNED NOT NULL,
  `statut` ENUM('En attente','Publié') NOT NULL DEFAULT 'En attente',
  `id_admin` INT(11) DEFAULT NULL,
  `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_publication` DATETIME DEFAULT NULL,
  `date_modification` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_memoire`),
  KEY `idx_memoire_statut_date` (`statut`,`date_publication`),
  KEY `idx_memoire_annee` (`annee_academique`),
  KEY `idx_memoire_filiere` (`id_filiere`),
  CONSTRAINT `fk_memoire_filiere`
    FOREIGN KEY (`id_filiere`) REFERENCES `filiere` (`idFiliere`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_memoire_admin`
    FOREIGN KEY (`id_admin`) REFERENCES `administrateur` (`idAdmin`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
