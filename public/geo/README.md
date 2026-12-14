Base map layers for the timeline page, from Natural Earth 1:10m (public domain, naturalearthdata.com),
simplified by `bin/build-basemap`. The physical layers contain no labels.

`borders1600.json`: the states of Europe around 1600, from Historical Basemaps by Alexandre Ourednik
(github.com/aourednik/historical-basemaps, GPL-3.0), built by `bin/build-borders-1600`. World-scale precision:
check against other sources before relying on a border in detail. The frontier between Royal and Ottoman Hungary is
not in the source: it is an approximate line drawn by hand in that script.

## Political labels around 1600

These are short English atlas names. They mix kingdoms, composite monarchies,
dependencies and regions. A separate outline does not establish sovereignty.
The generator keeps source names for processing and applies display names at export.

- **United Provinces and Spanish Netherlands.** The north was also called the Dutch Republic.
  Habsburg Netherlands is defensible for the south. Spanish Netherlands follows
  [Oxford's convention](https://academic.oup.com/reference/62416/reference-article-abstract/555926615)
  for a period that includes limited autonomy under Albert and Isabella (1598–1621).
- **Kingdom of Hungary.** Here the label covers only the Habsburg-held area.
  [Hungarian historiography](https://epa.oszk.hu/04400/04406/00006/pdf/EPA04406_ephemeris_hungarologica_2023_2_090-097.pdf#page=3)
  distinguishes the kingdom from the retrospective term Royal Hungary.
- **Tuscany, Genoa, Milan, Naples, Papal States, Sardinia, Savoy, Sicily and Venice.**
  Use territorial shorthand throughout Italy. Florence was the Medici capital.
  See [the Medici chronology](https://piazzadeicavalieri.sns.it/en/the-piazza-over-the-centuries/historical-periods/early-modern-period/the-medici-dynasty/)
  and [Italy in 1600](https://etc.usf.edu/maps/pages/7400/7402/7402.htm).
- **Valais and Swiss Confederation.** Keep Valais separate and avoid assigning
  a settled republican constitution during the [struggle over episcopal authority](https://doc.rero.ch/record/21461/files/I-N-268_1961_09_00.pdf).
- **Ducal Prussia, Poland-Lithuania and Muscovy.** Distinguish the
  [duchy under the Polish Crown](https://kmw.ip.olsztyn.pl/Zmiany-w-polozeniu-prawno-politycznym-Prus-Ksiazecych-wzgledem-korony-polskiej-w%2C209893%2C0%2C2.html)
  from Royal Prussia. Poland-Lithuania abbreviates the [Commonwealth](https://www.unesco.org/en/memory-world/act-union-lublin-document).
  Muscovy is an English geographical name for the Russian tsardom.
- **Saadian Morocco.** The [British Library](https://searcharchives.bl.uk/catalog/040-002047412)
  records Elizabeth's correspondence with Ahmad al-Mansur in 1600.
- **England and Ireland, Scotland, France, Spain and Portugal.** England and Ireland
  share a source feature and a monarch but were distinct kingdoms. Scotland had
  a separate crown until the [1603 personal union](https://commonslibrary.parliament.uk/research-briefings/cbp-10649/).
  Spain and Portugal share a ruler at this date but retain separate labels.
- **Denmark-Norway, Sweden and Finnmark.** Sweden includes Finnish lands.
  Finnmark is regional shorthand in an area of [overlapping claims](https://gtsvn.uit.no/freecorpus/orig/nob/admin/depts/regjeringen.no/2_id_195310.html).
- **Holy Roman Empire, Ottoman Empire and Crimean Khanate.** Keep the conventional
  names. The map simplifies internal jurisdictions and Ottoman dependencies.
  See the [European overview](https://www.movingpolygons.com/atlas/europe/1600)
  and the geographic limitations in the generator.
