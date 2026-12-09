-- Ejecutar UNA vez en la base ecommerce
ALTER TABLE cabanas
  ADD numero_cabana INT NULL UNIQUE AFTER id_cabana;
