<div class="tool-box bg-white p-20p pipe-view">
    <h3 class="title"><?php esc_html_e('Import Comments in CSV Format:', 'comments-import-export-woocommerce'); ?></h3>
    <p><?php esc_html_e('Import comments in CSV format from different sources (  from your computer OR from another server via FTP )', 'comments-import-export-woocommerce'); ?></p>
    <p class="submit">
        <?php
        $merge_url = admin_url('admin.php?import=product_comments_csv&merge=1');
        $import_url = admin_url('admin.php?import=product_comments_csv');
        ?>
        <a class="button button-primary" id="mylink" href="<?php echo esc_url(admin_url('admin.php?import=product_comments_csv')); ?>"><?php esc_html_e('Import Comments', 'comments-import-export-woocommerce'); ?></a>
        &nbsp;
        <input type="checkbox" id="merge" value="0">
        <label for="merge"><?php esc_html_e('Merge comments if exists', 'comments-import-export-woocommerce'); ?></label> <br>
    </p>
</div>
<script type="text/javascript">
    jQuery(function () {
        // Keep the button's URL in step with the checkbox. Browsers can restore a ticked box
        // on back/forward or reload without firing an event, which used to leave the link
        // pointing at a plain import while the box showed "Merge".
        // The URLs are JSON string literals: esc_js() would HTML-escape "&" to "&amp;", and the
        // link would then send "amp;merge=1", so the import ran without merge.
        var hw_cmt_merge_url = <?php echo wp_json_encode(esc_url_raw($merge_url)); ?>;
        var hw_cmt_import_url = <?php echo wp_json_encode(esc_url_raw($import_url)); ?>;
        function hw_cmt_sync_merge_link() {
            jQuery('#mylink').attr('href', jQuery('#merge').is(':checked') ? hw_cmt_merge_url : hw_cmt_import_url);
        }
        jQuery('#merge').on('change', hw_cmt_sync_merge_link);
        jQuery(window).on('pageshow', hw_cmt_sync_merge_link);
        hw_cmt_sync_merge_link();
    });
</script>
