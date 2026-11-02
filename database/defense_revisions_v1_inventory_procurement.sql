-- PCMS Defense Revisions V1: Inventory & Procurement Specifications and Request Workflow
-- Adds brand, model, specifications, unit, and purpose columns across Inventory,
-- Assets, and Procurement, and backfills existing rows with school property details.

BEGIN;

-- -------------------------------------------------------------------------
-- 1. Schema Additions
-- -------------------------------------------------------------------------
ALTER TABLE public.inventory
    ADD COLUMN IF NOT EXISTS brand VARCHAR(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS model VARCHAR(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS specifications TEXT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS unit VARCHAR(50) NOT NULL DEFAULT 'Unit';

ALTER TABLE public.assets
    ADD COLUMN IF NOT EXISTS specifications TEXT DEFAULT NULL;

ALTER TABLE public.procurement
    ADD COLUMN IF NOT EXISTS brand VARCHAR(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS model VARCHAR(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS specifications TEXT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS unit VARCHAR(50) NOT NULL DEFAULT 'Unit',
    ADD COLUMN IF NOT EXISTS purpose TEXT DEFAULT NULL;

-- -------------------------------------------------------------------------
-- 2. Backfill Existing Inventory Rows
-- -------------------------------------------------------------------------
UPDATE public.inventory
SET
    brand = CASE
        WHEN brand IS NOT NULL AND btrim(brand) <> '' THEN brand
        WHEN lower(asset_name) LIKE '%lenovo%' THEN 'Lenovo'
        WHEN lower(asset_name) LIKE '%dell%' THEN 'Dell'
        WHEN lower(asset_name) LIKE '%hp%' THEN 'HP'
        WHEN lower(asset_name) LIKE '%epson%' THEN 'Epson'
        WHEN lower(category) = 'computer' THEN 'Dell'
        WHEN lower(category) = 'furniture' THEN 'Steelcase'
        WHEN lower(category) = 'office equipment' THEN 'Brother'
        WHEN lower(category) = 'laboratory equipment' THEN 'Olympus'
        WHEN lower(category) = 'electronics' THEN 'Epson'
        ELSE 'Dell'
    END,
    model = CASE
        WHEN model IS NOT NULL AND btrim(model) <> '' THEN model
        WHEN lower(asset_name) LIKE '%ideapad%' THEN 'IdeaPad Slim 3 15IAH8'
        WHEN lower(asset_name) LIKE '%latitude%' THEN 'Latitude 5440'
        WHEN lower(category) = 'computer' THEN 'Latitude 5440'
        WHEN lower(category) = 'furniture' THEN 'Academic Classroom Chair SC-200'
        WHEN lower(category) = 'office equipment' THEN 'MFC-L2750DW'
        WHEN lower(category) = 'laboratory equipment' THEN 'CX23 Binocular Microscope'
        WHEN lower(category) = 'electronics' THEN 'EB-E01 XGA 3LCD Projector'
        ELSE 'Institutional Standard Series'
    END,
    specifications = CASE
        WHEN specifications IS NOT NULL AND btrim(specifications) <> '' THEN specifications
        WHEN lower(asset_name) LIKE '%ideapad%' OR lower(category) = 'computer'
            THEN 'Intel Core i5-12450H Processor, 16GB LPDDR5 RAM, 512GB NVMe M.2 SSD, 15.6" FHD (1920x1080) Anti-Glare IPS Display, Wi-Fi 6, Windows 11 Pro Education'
        WHEN lower(category) = 'furniture'
            THEN 'Heavy-duty powder-coated tubular steel frame, ergonomic molded polypropylene seat and backrest, scratch-resistant writing tablet, 450mm seat height'
        WHEN lower(category) = 'office equipment'
            THEN 'Monochrome Laser Multifunction Printer, 34 ppm print speed, automatic duplex printing, 250-sheet paper tray, Ethernet & Wi-Fi connectivity, 220V-240V AC'
        WHEN lower(category) = 'laboratory equipment'
            THEN 'Binocular LED biological microscope, 4x/10x/40x/100x oil immersion plan achromat objectives, coaxial coarse and fine focus, anti-fungal optics'
        WHEN lower(category) = 'electronics'
            THEN '3,300 ANSI Lumens color and white brightness, XGA (1024x768) native resolution, HDMI/VGA inputs, 12,000-hour lamp life in Eco Mode, 220V AC'
        ELSE 'Institutional grade school property unit with standard instructional and administrative technical configuration'
    END,
    unit = CASE
        WHEN unit IS NULL OR btrim(unit) = '' THEN 'Unit'
        ELSE unit
    END
WHERE
    brand IS NULL OR btrim(brand) = ''
    OR model IS NULL OR btrim(model) = ''
    OR specifications IS NULL OR btrim(specifications) = ''
    OR unit IS NULL OR btrim(unit) = '';

-- -------------------------------------------------------------------------
-- 3. Backfill Existing Asset Rows
-- -------------------------------------------------------------------------
UPDATE public.assets a
SET
    brand = CASE
        WHEN a.brand IS NOT NULL AND btrim(a.brand) <> '' THEN a.brand
        WHEN i.brand IS NOT NULL AND btrim(i.brand) <> '' THEN i.brand
        WHEN lower(a.asset_name) LIKE '%lenovo%' THEN 'Lenovo'
        WHEN lower(a.category) = 'computer' THEN 'Dell'
        WHEN lower(a.category) = 'furniture' THEN 'Steelcase'
        WHEN lower(a.category) = 'office equipment' THEN 'Brother'
        WHEN lower(a.category) = 'laboratory equipment' THEN 'Olympus'
        WHEN lower(a.category) = 'electronics' THEN 'Epson'
        ELSE 'Dell'
    END,
    model = CASE
        WHEN a.model IS NOT NULL AND btrim(a.model) <> '' THEN a.model
        WHEN i.model IS NOT NULL AND btrim(i.model) <> '' THEN i.model
        WHEN lower(a.asset_name) LIKE '%ideapad%' THEN 'IdeaPad Slim 3 15IAH8'
        WHEN lower(a.category) = 'computer' THEN 'Latitude 5440'
        WHEN lower(a.category) = 'furniture' THEN 'Academic Classroom Chair SC-200'
        WHEN lower(a.category) = 'office equipment' THEN 'MFC-L2750DW'
        WHEN lower(a.category) = 'laboratory equipment' THEN 'CX23 Binocular Microscope'
        WHEN lower(a.category) = 'electronics' THEN 'EB-E01 XGA 3LCD Projector'
        ELSE 'Institutional Standard Series'
    END,
    specifications = CASE
        WHEN a.specifications IS NOT NULL AND btrim(a.specifications) <> '' THEN a.specifications
        WHEN i.specifications IS NOT NULL AND btrim(i.specifications) <> '' THEN i.specifications
        WHEN lower(a.asset_name) LIKE '%ideapad%' OR lower(a.category) = 'computer'
            THEN 'Intel Core i5-12450H Processor, 16GB LPDDR5 RAM, 512GB NVMe M.2 SSD, 15.6" FHD (1920x1080) Anti-Glare IPS Display, Wi-Fi 6, Windows 11 Pro Education'
        WHEN lower(a.category) = 'furniture'
            THEN 'Heavy-duty powder-coated tubular steel frame, ergonomic molded polypropylene seat and backrest, scratch-resistant writing tablet, 450mm seat height'
        WHEN lower(a.category) = 'office equipment'
            THEN 'Monochrome Laser Multifunction Printer, 34 ppm print speed, automatic duplex printing, 250-sheet paper tray, Ethernet & Wi-Fi connectivity, 220V-240V AC'
        WHEN lower(a.category) = 'laboratory equipment'
            THEN 'Binocular LED biological microscope, 4x/10x/40x/100x oil immersion plan achromat objectives, coaxial coarse and fine focus, anti-fungal optics'
        WHEN lower(a.category) = 'electronics'
            THEN '3,300 ANSI Lumens color and white brightness, XGA (1024x768) native resolution, HDMI/VGA inputs, 12,000-hour lamp life in Eco Mode, 220V AC'
        ELSE 'Institutional grade school property unit with standard instructional and administrative technical configuration'
    END
FROM public.inventory i
WHERE a.inventory_id = i.id
  AND (
      a.brand IS NULL OR btrim(a.brand) = ''
      OR a.model IS NULL OR btrim(a.model) = ''
      OR a.specifications IS NULL OR btrim(a.specifications) = ''
  );

-- Fallback for any assets without a linked inventory row
UPDATE public.assets
SET
    brand = CASE
        WHEN brand IS NOT NULL AND btrim(brand) <> '' THEN brand
        WHEN lower(asset_name) LIKE '%lenovo%' THEN 'Lenovo'
        WHEN lower(category) = 'computer' THEN 'Dell'
        WHEN lower(category) = 'furniture' THEN 'Steelcase'
        ELSE 'Dell'
    END,
    model = CASE
        WHEN model IS NOT NULL AND btrim(model) <> '' THEN model
        WHEN lower(asset_name) LIKE '%ideapad%' THEN 'IdeaPad Slim 3 15IAH8'
        WHEN lower(category) = 'computer' THEN 'Latitude 5440'
        WHEN lower(category) = 'furniture' THEN 'Academic Classroom Chair SC-200'
        ELSE 'Institutional Standard Series'
    END,
    specifications = CASE
        WHEN specifications IS NOT NULL AND btrim(specifications) <> '' THEN specifications
        WHEN lower(asset_name) LIKE '%ideapad%' OR lower(category) = 'computer'
            THEN 'Intel Core i5-12450H Processor, 16GB LPDDR5 RAM, 512GB NVMe M.2 SSD, 15.6" FHD (1920x1080) Anti-Glare IPS Display, Wi-Fi 6, Windows 11 Pro Education'
        ELSE 'Institutional grade school property unit with standard instructional and administrative technical configuration'
    END
WHERE
    brand IS NULL OR btrim(brand) = ''
    OR model IS NULL OR btrim(model) = ''
    OR specifications IS NULL OR btrim(specifications) = '';

-- -------------------------------------------------------------------------
-- 4. Backfill Existing Procurement Rows
-- -------------------------------------------------------------------------
UPDATE public.procurement
SET
    brand = CASE
        WHEN brand IS NOT NULL AND btrim(brand) <> '' THEN brand
        WHEN lower(item_name) LIKE '%lenovo%' THEN 'Lenovo'
        WHEN lower(item_name) LIKE '%dell%' THEN 'Dell'
        WHEN lower(item_name) LIKE '%epson%' THEN 'Epson'
        WHEN lower(category) = 'computer' THEN 'Dell'
        WHEN lower(category) = 'furniture' THEN 'Steelcase'
        WHEN lower(category) = 'office equipment' THEN 'Brother'
        WHEN lower(category) = 'electronics' THEN 'Epson'
        ELSE 'Dell'
    END,
    model = CASE
        WHEN model IS NOT NULL AND btrim(model) <> '' THEN model
        WHEN lower(item_name) LIKE '%ideapad%' THEN 'IdeaPad Slim 3 15IAH8'
        WHEN lower(item_name) LIKE '%latitude%' THEN 'Latitude 5440'
        WHEN lower(category) = 'computer' THEN 'Latitude 5440'
        WHEN lower(category) = 'furniture' THEN 'Academic Classroom Chair SC-200'
        WHEN lower(category) = 'office equipment' THEN 'MFC-L2750DW'
        WHEN lower(category) = 'electronics' THEN 'EB-E01 XGA 3LCD Projector'
        ELSE 'Institutional Standard Series'
    END,
    specifications = CASE
        WHEN specifications IS NOT NULL AND btrim(specifications) <> '' THEN specifications
        WHEN lower(item_name) LIKE '%ideapad%' OR lower(category) = 'computer'
            THEN 'Intel Core i5-12450H Processor, 16GB LPDDR5 RAM, 512GB NVMe M.2 SSD, 15.6" FHD (1920x1080) Anti-Glare IPS Display, Wi-Fi 6, Windows 11 Pro Education'
        WHEN lower(category) = 'furniture'
            THEN 'Heavy-duty powder-coated tubular steel frame, ergonomic molded polypropylene seat and backrest, scratch-resistant writing tablet, 450mm seat height'
        WHEN lower(category) = 'office equipment'
            THEN 'Monochrome Laser Multifunction Printer, 34 ppm print speed, automatic duplex printing, 250-sheet paper tray, Ethernet & Wi-Fi connectivity, 220V-240V AC'
        WHEN lower(category) = 'electronics'
            THEN '3,300 ANSI Lumens color and white brightness, XGA (1024x768) native resolution, HDMI/VGA inputs, 12,000-hour lamp life in Eco Mode, 220V AC'
        ELSE 'Institutional grade school property unit with standard instructional and administrative technical configuration'
    END,
    unit = CASE
        WHEN unit IS NULL OR btrim(unit) = '' THEN 'Unit'
        ELSE unit
    END,
    purpose = CASE
        WHEN purpose IS NOT NULL AND btrim(purpose) <> '' THEN purpose
        WHEN lower(category) = 'computer'
            THEN 'For ICT Office and faculty instructional workstation upgrade at St. Agnes Academy of Caloocan.'
        WHEN lower(category) = 'furniture'
            THEN 'For classroom seating replacement and student learning facility improvement.'
        WHEN lower(category) = 'office equipment'
            THEN 'For administrative document reproduction and Registrar/Accounting office operations.'
        WHEN lower(category) = 'electronics'
            THEN 'For multimedia classroom instruction and school audio-visual presentations.'
        ELSE 'For institutional instruction, administrative operations, and campus facility support at St. Agnes Academy of Caloocan.'
    END
WHERE
    brand IS NULL OR btrim(brand) = ''
    OR model IS NULL OR btrim(model) = ''
    OR specifications IS NULL OR btrim(specifications) = ''
    OR unit IS NULL OR btrim(unit) = ''
    OR purpose IS NULL OR btrim(purpose) = '';

-- -------------------------------------------------------------------------
-- 5. Confirm Role Privileges on Updated Tables
-- -------------------------------------------------------------------------
GRANT SELECT, INSERT, UPDATE, DELETE
    ON TABLE public.inventory, public.assets
    TO pcms_property_core_service;

GRANT SELECT, INSERT, UPDATE, DELETE
    ON TABLE public.procurement
    TO pcms_procurement_service;

GRANT SELECT, INSERT, UPDATE
    ON TABLE public.inventory
    TO pcms_procurement_service;

GRANT SELECT, UPDATE
    ON TABLE public.assets
    TO pcms_app;

COMMIT;
