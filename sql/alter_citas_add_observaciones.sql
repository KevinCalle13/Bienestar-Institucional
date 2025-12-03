USE sgi_inan;

ALTER TABLE citas
ADD COLUMN observaciones TEXT NULL AFTER estado;