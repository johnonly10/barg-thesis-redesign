{{-- Print styles shared by the reports and the receipt. dompdf only knows CSS 2.1, so the layout uses tables. --}}
<style>
    @page { margin: 34px 40px 56px; }

    body { margin: 0; color: #1f2937; font-family: "DejaVu Sans", sans-serif; font-size: 8.5px; line-height: 1.4; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 0; vertical-align: top; text-align: left; }
    .right { text-align: right; }
    .muted { color: #64748b; }

    .letterhead { border-bottom: 2px solid #14532d; }
    .letterhead td { padding-bottom: 10px; text-align: center; vertical-align: middle; }
    .letterhead__logo { width: 76px; }
    .letterhead__logo img { height: 54px; }
    .letterhead__name { font-size: 14px; font-weight: bold; letter-spacing: 0.6px; }
    .letterhead__small { color: #475569; font-size: 8px; }
    .letterhead__office { margin-top: 4px; font-size: 8.5px; font-weight: bold; text-transform: uppercase; }

    .title { margin: 16px 0 12px; }
    .title td { vertical-align: bottom; }
    .title h1 { margin: 0; color: #0f172a; font-size: 17px; line-height: 1.2; }
    .title p { margin: 4px 0 0; color: #475569; font-size: 9px; }
    .title__meta { width: 250px; }
    .title__meta td { padding: 1px 0; font-size: 8px; }
    .title__meta td:first-child { width: 78px; color: #64748b; }

    h2 { margin: 16px 0 6px; color: #14532d; font-size: 10.5px; line-height: 1.3; page-break-after: avoid; }

    .info { border: 1px solid #dbe2ea; background: #f8fafc; }
    .info td { padding: 5px 9px; }
    .info td.info__label { width: 90px; color: #64748b; }

    .stats { border: 1px solid #dbe2ea; }
    .stats td { padding: 8px 9px; border: 1px solid #dbe2ea; }
    .stats__label { color: #64748b; font-size: 7.5px; }
    .stats__value { margin-top: 2px; color: #0f172a; font-size: 12px; font-weight: bold; white-space: nowrap; }

    ul { margin: 8px 0 0; padding-left: 14px; }
    li { margin-bottom: 3px; }

    .data { table-layout: fixed; }
    .data th { padding: 6px; border-bottom: 1px solid #14532d; background: #ecf4ee; color: #14532d; font-size: 8px; font-weight: bold; vertical-align: bottom; }
    .data td { padding: 5px 6px; border-bottom: 1px solid #e5eaf0; word-wrap: break-word; }
    .data tr { page-break-inside: avoid; }
    .data .num { text-align: right; }
    .data .tight { white-space: nowrap; }
    .data .total td { border-top: 1px solid #14532d; border-bottom: 1px solid #14532d; background: #f8fafc; font-weight: bold; }
    .data .none { padding: 16px; color: #64748b; text-align: center; }

    .notes { margin-top: 12px; color: #64748b; font-size: 7.5px; }
    .notes p { margin: 0 0 2px; }

    .signatures { margin-top: 26px; page-break-inside: avoid; }
    .signatures td { width: 33.3%; padding: 0 18px 20px 0; }
    .signatures__label { color: #64748b; }
    .signatures__name { margin-top: 28px; padding-top: 3px; border-top: 1px solid #475569; font-weight: bold; }
</style>
