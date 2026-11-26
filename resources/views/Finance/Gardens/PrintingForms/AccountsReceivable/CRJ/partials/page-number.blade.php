{{--
    dompdf inline-PHP page numbering. Requires config/dompdf.php "enable_php" => true.
    Stamps "Page: X / Y" at the bottom-right of every page. {PAGE_NUM} / {PAGE_COUNT}
    are dompdf placeholders substituted at output time. We stamp via the canvas because
    the CSS counter(pages) token is unreliable in dompdf 2.0.x (renders "/ 0").
    Adjust the -30 x/y offsets below if the footer needs nudging.
--}}
<script type="text/php">
    if (isset($pdf)) {
        $font      = $fontMetrics->getFont("DejaVu Sans", "bold");
        $size      = 7;
        $text      = "Page: {PAGE_NUM} / {PAGE_COUNT}";
        $textWidth = $fontMetrics->getTextWidth("Page: 99 / 99", $font, $size);
        $x = $pdf->get_width()  - $textWidth - 30;
        $y = $pdf->get_height() - 30;
        $pdf->page_text($x, $y, $text, $font, $size, array(0, 0, 0));
    }
</script>
