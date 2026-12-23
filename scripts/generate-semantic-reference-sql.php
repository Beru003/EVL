<?php

// Jalankan dari root proyek untuk memperbarui skrip Supabase.
$examples = require __DIR__.'/../database/data/semantic_references.php';
$values = [];
$index = 0;
foreach ($examples as $code => $texts) {
    foreach ($texts as $text) {
        $quote = static fn (string $value) => "'".str_replace("'", "''", $value)."'";
        $values[] = '        ('.(++$index).', '.$quote($code).', '.$quote($text).')';
    }
}

$sql = <<<'SQL'
-- Jalankan setelah tabel semantic_references tersedia.
-- Menambah referensi yang belum ada, tanpa mengubah data admin.
BEGIN;
LOCK TABLE public.semantic_references IN EXCLUSIVE MODE;
WITH examples (ordinal, risk_code, text) AS (
    VALUES
%VALUES%
), missing AS (
    SELECT e.*,
        row_number() OVER (PARTITION BY e.risk_code ORDER BY e.ordinal) AS position_in_code
    FROM examples e
    WHERE NOT EXISTS (
        SELECT 1 FROM public.semantic_references r
        WHERE r.risk_code = e.risk_code AND r.text = e.text
    )
), eligible AS (
    SELECT m.* FROM missing m
    WHERE m.position_in_code + (
        SELECT count(*) FROM public.semantic_references r WHERE r.risk_code = m.risk_code
    ) <= 25
), candidates AS (
    SELECT e.*, row_number() OVER (ORDER BY e.ordinal) AS position_total FROM eligible e
)
INSERT INTO public.semantic_references (risk_code, text, is_active, created_at, updated_at)
SELECT risk_code, text, true, now(), now() FROM candidates
WHERE position_total <= greatest(0, 100 - (SELECT count(*) FROM public.semantic_references));
COMMIT;
SQL;

file_put_contents(__DIR__.'/../docs/supabase-semantic-references-expand.sql', str_replace('%VALUES%', implode(",\n", $values), $sql)."\n");
