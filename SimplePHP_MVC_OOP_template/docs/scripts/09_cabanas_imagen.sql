ALTER TABLE cabanas
  ADD COLUMN imagen VARCHAR(255) NULL DEFAULT 'area_social_1.jpg' AFTER descripcion;

UPDATE cabanas SET imagen = 'cabana_catalejo_1.jpg' WHERE numero_cabana = 1 OR nombre LIKE '%Catalejo%';
UPDATE cabanas SET imagen = 'cabana_estribor_1.jpg' WHERE numero_cabana = 2 OR nombre LIKE '%Estribor%';
UPDATE cabanas SET imagen = 'cabana_familiar_la_perla_1.jpg' WHERE numero_cabana = 3 OR nombre LIKE '%Perla%';
UPDATE cabanas SET imagen = 'cabana_timonel_1.jpg' WHERE numero_cabana = 4 OR nombre LIKE '%Timonel%';
UPDATE cabanas SET imagen = 'area_social_1.jpg' WHERE imagen IS NULL OR imagen = '';
