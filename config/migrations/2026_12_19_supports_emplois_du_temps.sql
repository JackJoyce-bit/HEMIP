-- HEMIP — migration : supports de cours et emplois du temps publiés
-- Prérequis : 2026_11_27_pedagogie.sql déjà appliquée.
-- À exécuter une seule fois sur la base tp_php.

CREATE TABLE `emploi_du_temps` (
  `id_emploi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_classe` INT UNSIGNED NOT NULL,
  `titre` VARCHAR(150) NOT NULL,
  `fichier_image` VARCHAR(255) NOT NULL,
  `fichier_pdf` VARCHAR(255) NOT NULL,
  `id_admin` INT(11) DEFAULT NULL,
  `date_publication` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_modification` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_emploi`),
  KEY `idx_emploi_classe_date` (`id_classe`,`date_publication`),
  CONSTRAINT `fk_emploi_classe`
    FOREIGN KEY (`id_classe`) REFERENCES `classe_pedagogique` (`id_classe`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_emploi_admin`
    FOREIGN KEY (`id_admin`) REFERENCES `administrateur` (`idAdmin`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `support_cours` (
  `id_support` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_enseignant` INT UNSIGNED NOT NULL,
  `id_classe` INT UNSIGNED NOT NULL,
  `id_module` INT UNSIGNED NOT NULL,
  `titre` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `date_publication` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_support`),
  KEY `idx_support_classe_date` (`id_classe`,`date_publication`),
  KEY `idx_support_enseignant_date` (`id_enseignant`,`date_publication`),
  KEY `idx_support_module` (`id_module`),
  CONSTRAINT `fk_support_enseignant`
    FOREIGN KEY (`id_enseignant`) REFERENCES `enseignant` (`id_enseignant`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_support_classe`
    FOREIGN KEY (`id_classe`) REFERENCES `classe_pedagogique` (`id_classe`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_support_module`
    FOREIGN KEY (`id_module`) REFERENCES `module_pedagogique` (`id_module`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `support_ressource` (
  `id_ressource` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_support` INT UNSIGNED NOT NULL,
  `type` ENUM('fichier','lien') NOT NULL,
  `libelle` VARCHAR(255) NOT NULL,
  `chemin` VARCHAR(255) DEFAULT NULL,
  `url` VARCHAR(500) DEFAULT NULL,
  `mime` VARCHAR(100) DEFAULT NULL,
  `taille` INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id_ressource`),
  KEY `idx_ressource_support` (`id_support`),
  CONSTRAINT `fk_ressource_support`
    FOREIGN KEY (`id_support`) REFERENCES `support_cours` (`id_support`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_ressource_contenu`
    CHECK ((`type` = 'fichier' AND `chemin` IS NOT NULL) OR (`type` = 'lien' AND `url` IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
