# Źródła dokumentacji ShipX

Zebrane 2026-08-06 z oficjalnego Confluence InPost Developer Documentations.

## Portal główny

- [API ShipX](https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/622754/API+ShipX)
- [FAQ integracji](https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/451903492/InPost+Integration+FAQ)
- [Proces integracji](https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/47415642/Integration+process+with+InPost+services)

## Core docs

| Temat | URL |
|---|---|
| General Information | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/28639247 |
| Organization | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153487/Organization |
| Shipment | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153485/Shipment |
| Simplified create | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153501/Creating+a+shipment+in+the+simplified+mode |
| Offer mode | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153503/Shipment+creation+in+offer+mode |
| Label download | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153509/Shipment+label+download |
| Points | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153493/Points+Parcel+Locker+ParcelPoint |
| Display of points | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/46465025/Display+of+collection+points |
| Tracking | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153479/Shipment+Tracking |
| Statuses | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153478 |
| Dispatch Order | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153482/Dispatch+Order |
| Searching DO | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153497/Searching+and+sorting+Dispatch+Orders |
| Webhooks | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153494/Webhooks |
| Weekend shipments | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/47382917/Service+Weekend+shipments |
| MPK (place of cost creation) | https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153488/Place+of+cost+creation+MPK |
| COD report | Endpoint `GET .../reports/cod` (query: `start_date`, `end_date`, `format`); Confluence page bywa archiwizowany — zob. [16-mpk-reports.md](16-mpk-reports.md); historyczny link społecznościowy: https://docs.inpost24.com/pages/viewpage.action?pageId=18513968 |

## Operacyjne

- Instrukcja tokena PDF: https://inpost.pl/sites/default/files/2022-03/instrukcja-konfiguracji-api-shipx.pdf
- Manager prod: https://manager.paczkomaty.pl
- Manager sandbox: https://sandbox-manager.paczkomaty.pl
- Formularz wsparcia: https://inpost.pl/formularz-wsparcie
- InPost Global APIs (inne produkty): https://developers.inpost-group.com/

## Środowiska

| | PL | IT |
|---|---|---|
| Prod | `https://api-shipx-pl.easypack24.net` | `https://api-shipx-it.easypack24.net` |
| Sandbox | `https://sandbox-api-shipx-pl.easypack24.net` | `https://stage-api-shipx-it.easypack24.net` |

## Postman (zamiast OpenAPI od InPost)

Oficjalnie brak OpenAPI/Swagger. Zamiast tego:

- [Authorization / Query Collections](https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153477/Authorization+Query+Collections) — `API ShipX 1.1.postman_collection.json` + env prod/sandbox

W tym repo speka OAS będzie w `openapi/` (patrz [13-openapi.md](13-openapi.md)).

## Uwaga

Confluence InPost bywa aktualizowany; przy implementacji konkretnego endpointu warto zweryfikować stronę źródłową.
Ta baza jest skrótem pod SDK, nie pełnym mirror'em docs.
