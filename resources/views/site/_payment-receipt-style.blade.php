<style>
    @page { size: A4 landscape; margin: 15mm; }
    * { box-sizing:border-box; }
    body { margin:0; color:#111; font-family:"DejaVu Sans",Arial,sans-serif; }
    .receipt-sheet {
        width:100%; border:1.5px solid #171717; border-spacing:0; border-collapse:separate;
        background:#fff; color:#111; font-size:12pt; line-height:1.25;
        page-break-inside:avoid; -webkit-print-color-adjust:exact; print-color-adjust:exact;
    }
    .receipt-sheet > tbody > tr > td { vertical-align:top; }
    .receipt-band-wide { width:9mm; background:#111; }
    .receipt-band-gap { width:2.2mm; background:#fff; }
    .receipt-band-thin { width:2mm; background:#111; }
    .receipt-main { padding:5mm 6mm 5mm 6mm; word-wrap:break-word; }
    .receipt-kop { border-bottom:1px solid #111; padding-bottom:2mm; margin:0; }
    .receipt-logo-line { border-bottom:1px solid #111; padding-bottom:2mm; margin-bottom:2mm; min-height:11mm; }
    .receipt-logo { max-width:75mm; max-height:15mm; height:auto; width:auto; display:block; }
    .receipt-name { font-size:16pt; font-weight:bold; margin:0; }
    .receipt-title {
        font-family:"DejaVu Serif",Georgia,serif; font-size:18pt; font-weight:bold;
        letter-spacing:.5px; text-align:center; border-bottom:1px solid #111; margin:0; padding:2mm 0;
    }
    .receipt-identity, .receipt-amounts, .receipt-footer, .receipt-meta {
        width:100%; border-collapse:collapse; table-layout:fixed;
    }
    .receipt-identity { margin:2mm 0 1mm; }
    .receipt-identity td { padding:3mm 1mm 2mm 0; vertical-align:bottom; }
    .receipt-identity .number-label { width:17%; }
    .receipt-identity .number-value { width:36%; }
    .receipt-identity .room-label { width:25%; padding-left:5mm; }
    .receipt-identity .room-value { width:22%; }
    .receipt-line { display:block; border-bottom:1px solid #111; font-weight:bold; min-height:1.4em; padding-bottom:1mm; word-wrap:break-word; }
    .receipt-section-heading { font-size:13pt; font-weight:bold; padding:1mm 0; border-top:1px solid #111; border-bottom:1px solid #111; margin:0; }
    .receipt-amounts td { padding:2mm 1mm 2mm 0; vertical-align:middle; }
    .receipt-amounts .charge-label { width:24%; }
    .receipt-amounts .colon { width:4%; }
    .receipt-amounts .charge-amount { width:72%; font-weight:bold; }
    .receipt-amounts .rent-row td { border-bottom:1px dotted #777; }
    .receipt-amounts .total-row td { background:#f0f0f0; border-top:1px solid #111; border-bottom:1px solid #111; font-size:14pt; font-weight:bold; }
    .receipt-amounts .total-row td:first-child { padding-left:2mm; border-left:1px solid #111; }
    .receipt-amounts .total-row td:last-child { border-right:1px solid #111; }
    .receipt-note { border-bottom:1px solid #111; padding:2mm 0; font-size:10pt; line-height:1.25; white-space:pre-line; word-wrap:break-word; }
    .receipt-footer { margin-top:2mm; }
    .receipt-footer > tbody > tr > td { vertical-align:top; }
    .receipt-details { width:66%; }
    .receipt-sign-cell { width:34%; padding-left:5mm; }
    .receipt-meta td { border-bottom:1px solid #111; padding:2mm 1mm 2mm 0; vertical-align:top; word-wrap:break-word; }
    .receipt-meta .meta-label { width:28%; }
    .receipt-meta .meta-colon { width:4%; }
    .receipt-meta .meta-value { width:68%; font-weight:bold; }
    .receipt-signature { text-align:center; }
    .receipt-signed-date { margin:1mm 0 0; }
    .receipt-sign-image { height:20mm; text-align:center; padding-top:1mm; border-bottom:1px solid #111; }
    .receipt-sign-image img { max-width:50mm; max-height:19mm; }
    .receipt-owner-name { font-weight:bold; margin:1mm 0 0; }
    .receipt-owner-role { font-style:italic; font-size:10pt; }
    .receipt-void { border:1px solid #991b1b; color:#991b1b; font-weight:bold; text-align:center; padding:2mm; margin-bottom:2mm; }
    /* Keep even lengthy names and cancellation notes on a single landscape sheet. */
    .receipt-compact { font-size:10pt; line-height:1.2; }
    .receipt-compact .receipt-main { padding:3mm 5mm; }
    .receipt-compact .receipt-logo { max-height:12mm; }
    .receipt-compact .receipt-title { font-size:15pt; padding:1mm 0; }
    .receipt-compact .receipt-section-heading { font-size:11pt; }
    .receipt-compact .receipt-identity td, .receipt-compact .receipt-amounts td,
    .receipt-compact .receipt-meta td { padding-top:1mm; padding-bottom:1mm; }
    .receipt-compact .receipt-amounts .total-row td { font-size:12pt; }
    .receipt-compact .receipt-sign-image { height:16mm; }
    .receipt-compact .receipt-sign-image img { max-height:15mm; }
</style>
