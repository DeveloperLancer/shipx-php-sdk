# Faza 07 — Testy, fixtures, docs

## 1. Fixtures

```
tests/Fixture/Label/sample.pdf          # minimal "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n…" bytes
tests/Fixture/Label/sample.zpl.txt      # "^XA^FO50,50^FDTest^FS^XZ"
tests/Fixture/Label/sample.zip.bin      # optional minimal PK\x03\x04 stub
tests/Fixture/Error/invalid_action.json # jeśli brak — reuse/dopisz
tests/Fixture/Error/label_generation_failed.json
```

Minimal PDF wystarczy pod detekcję kind (prefix `%PDF`).

## 2. Unit tests (minimum)

| # | Case | Assert |
|---|---|---|
| 2.1 | Single PDF | body `%PDF…`, kind=Pdf, CT z headera, 1 request |
| 2.2 | Query format | URI zawiera `format=pdf`; **bez** `type` gdy null |
| 2.3 | Query type | `type=dpi300` gdy ustawione |
| 2.4 | Accept | header `*/*` |
| 2.5 | Bulk GET ids | URI `shipment_ids[]=1` & `=2` (encoded); format w query |
| 2.6 | Bulk POST | JSON `shipment_ids` + `format`; brak `type` gdy null; Accept `*/*` |
| 2.7 | `>100` ids | `InvalidRequestException`, **0** HTTP |
| 2.8 | Pusta lista | `InvalidRequestException`, 0 HTTP |
| 2.9 | 400 `invalid_action` | `InvalidActionException`, operationId single |
| 2.10 | ZIP magic | kind=Zip |
| 2.11 | Content-Disposition | `filename=label.pdf` → `filename` property |
| 2.12 | QueryString unit | list encoding bez indeksów |
| 2.13 | LabelFormat::fromWire | `PDF` → pdf; unknown → InvalidRequest |

Bez Stage w DoD.

Pliki:

- `tests/Unit/Resource/LabelsResourceTest.php`  
- `tests/Unit/Serialization/BinaryResponseDecoderTest.php`  
- `tests/Unit/Internal/QueryStringTest.php`  
- `tests/Unit/Model/Label/LabelFormatTest.php` (opcjonalnie w Resource/Format)

## 3. README

Status: **Phase 07 — Labels**.

- Tabela format / type / uwagi (dpi300, EPL vs EPL2, max 100, ZIP)  
- Flow: create → (app: wait confirmed) → download — SDK nie łączy  
- Snippet:

```php
$label = $client->labels()->download($shipmentId)->data;
file_put_contents('label.pdf', $label->content); // aplikacja, nie SDK
```

## 4. `examples/download-label.php`

Env:

- `SHIPX_TOKEN` (required)  
- `SHIPX_SHIPMENT_ID` (required, już confirmed)  
- `SHIPX_LABEL_FORMAT` (optional, default `pdf`)  

Wypisz contentType, kind, filename, strlen(content); opcjonalnie zapisz do cwd jeśli env `SHIPX_LABEL_OUT` ustawione.
