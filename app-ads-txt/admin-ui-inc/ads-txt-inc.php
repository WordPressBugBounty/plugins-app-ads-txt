<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="adtm-row">

<div class="adtm-note" style="margin: 10px 0;">

        <p><?php echo  sprintf( wp_kses(
        /* translators: %s: address of the ads.txt file the site serves. */
        __( 'Once your settings are applied, please check your ads.txt files here. <a href="%s" target="_blank" class="note-btn">Your ads.txt</a>', 'app-ads-txt' ), array(
        'a' => array(
        'href'   => array(),
        'target' => array(),
        'class' => array(),
        ),
        ) ), esc_url( home_url( '/ads.txt' ) ) ); ?></p>

    </div>

    <h2><?php echo  esc_html__( 'Add rules for Ads.txt, one line at a time. Then save', 'app-ads-txt' ) ;?></h2>

    <?php if ( isset( $adtm__options['ads-txt'] ) && !empty($adtm__options['ads-txt']) ) { ?>

    <div class="adtm-repeater repeat-section" id="ads_txt_repeater" data-field-id="ads_txt_field_id"
        data-items-index-array="[<?php 
            $adtm_record_count = count($adtm__options['ads-txt']); 
            $adtm_record_position = 0; 
            foreach($adtm__options['ads-txt'] as $adtm_record) { 
                if(++$adtm_record_position !== $adtm_record_count) {
                    echo esc_attr($adtm_record['number']) . ",";
                } else {
                    echo esc_attr($adtm_record['number']);
                }
            }
        ?>]">
        
    <div class="repeat-items">
        <?php
        /*
         * Record values are printed with htmlspecialchars(), ENT_QUOTES and the site charset: quotes and
         * existing entities are encoded on every WordPress release and no filter runs, so the browser sends
         * back the stored text exactly. esc_attr() keeps an existing entity (WordPress 4.1 even decodes one),
         * and esc_textarea() runs the public textarea filter, which a site may use to give quotes back as typed.
         */
        foreach($adtm__options['ads-txt'] as $adtm_record) { ?>
        <div class="repeat-item" data-field-index="<?php echo esc_attr($adtm_record['number']); ?>">
            <table class="adtm-table">
                <tr>
                    <td>
                        <label><?php echo esc_html__( 'Ad Source Domain', 'app-ads-txt' ); ?></label>
                        <div class="adtm-tooltip">
                            <span class="dashicons dashicons-editor-help"></span>
                            <span class="adtm-tooltiptext">
                                <?php echo esc_html__('The canonical domain name of the SSP, Exchange, system that bidders connect to (they publishes a document detailing what domain name to use).', 'app-ads-txt'); ?>
                            </span>
                        </div>
                        <input class="repeat-el" type="text" 
                            value="<?php echo htmlspecialchars( $adtm_record['domain'], ENT_QUOTES, get_option( 'blog_charset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute value, see the comment above the records. ?>"
                            id="ads_txt_field_id[<?php echo esc_attr($adtm_record['number']); ?>][domain]" 
                            name="ads_txt_field_id[<?php echo esc_attr($adtm_record['number']); ?>][domain]" 
                            placeholder="<?php echo esc_attr__( 'Domain of Ads System', 'app-ads-txt' ); ?>">
                    </td>
                    <td>
                        <label><?php echo esc_html__( 'Publisher ID', 'app-ads-txt' ); ?></label>
                        <div class="adtm-tooltip">
                            <span class="dashicons dashicons-editor-help"></span>
                            <span class="adtm-tooltiptext">
                                <?php echo esc_html__('This must contain the same value used in transactions (i.e. OpenRTB bid requests) in the field specified by the SSP/exchange (For OpenRTB = publisher ID | For OpenDirect = publisher\'s organization ID).', 'app-ads-txt'); ?>
                            </span>
                        </div>
                        <input class="repeat-el" type="text" 
                            value="<?php echo htmlspecialchars( $adtm_record['pub'], ENT_QUOTES, get_option( 'blog_charset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute value, see the comment above the records. ?>"
                            id="ads_txt_field_id[<?php echo esc_attr($adtm_record['number']); ?>][pub]" 
                            name="ads_txt_field_id[<?php echo esc_attr($adtm_record['number']); ?>][pub]" 
                            placeholder="<?php echo esc_attr__( 'Publisher ID', 'app-ads-txt' ); ?>">
                    </td>
                    <td>
                        <label><?php echo esc_html__( 'Type of Relationship', 'app-ads-txt' ); ?></label>
                        <div class="adtm-tooltip">
                            <span class="dashicons dashicons-editor-help"></span>
                            <span class="adtm-tooltiptext">
                                <?php echo esc_html__('Your direct demand partners should be listed as "direct." If your partners are using third-party resellers to sell your inventory, such providers should be listed as "reseller." In any case, you should not add any provider to your ads-txt.txt file unless you or your partner have a direct relationship with them.', 'app-ads-txt'); ?>
                            </span>
                        </div>
                        <select class="repeat-el" name="ads_txt_field_id[<?php echo esc_attr($adtm_record['number']); ?>][relation]">
                            <option value="" <?php selected(empty($adtm_record['relation'])); ?>><?php echo esc_html__( 'Select Relationship', 'app-ads-txt' ); ?></option>
                            <option value="DIRECT" <?php selected($adtm_record['relation'], 'DIRECT'); ?>><?php echo esc_html__( 'Direct', 'app-ads-txt' ); ?></option>
                            <option value="RESELLER" <?php selected($adtm_record['relation'], 'RESELLER'); ?>><?php echo esc_html__( 'Reseller', 'app-ads-txt' ); ?></option>
                        </select>
                    </td>
                    <td>
                        <label><?php echo esc_html__( 'Ad Source ID', 'app-ads-txt' ); ?></label>
                        <div class="adtm-tooltip">
                            <span class="dashicons dashicons-editor-help"></span>
                            <span class="adtm-tooltiptext">
                                <?php echo esc_html__('An ID that uniquely identifies the advertising system within a certification authority.', 'app-ads-txt'); ?>
                            </span>
                        </div>
                        <input class="repeat-el" type="text" 
                            value="<?php echo htmlspecialchars( $adtm_record['cert'], ENT_QUOTES, get_option( 'blog_charset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute value, see the comment above the records. ?>"
                            id="ads_txt_field_id[<?php echo esc_attr($adtm_record['number']); ?>][cert]" 
                            name="ads_txt_field_id[<?php echo esc_attr($adtm_record['number']); ?>][cert]" 
                            placeholder="<?php echo esc_attr__( 'Ad Source ID', 'app-ads-txt' ); ?>">
                    </td>
                </tr>
            </table>
            
            <input type="hidden" class="repeat-el ad-field-number" 
                name="ads_txt_field_id[<?php echo esc_attr($adtm_record['number']); ?>][number]" 
                value="<?php echo htmlspecialchars( $adtm_record['number'], ENT_QUOTES, get_option( 'blog_charset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute value, see the comment above the records. ?>">
        </div>
        <?php } ?>
    </div>
</div>
        
        <?php } else { ?>

        <div class="adtm-repeater repeat-section" id="ads_txt_repeater" data-field-id="ads_txt_field_id" data-items-index-array="[1]">
        
        <div class="repeat-items">
            
            <div class="repeat-item" data-field-index="1">

                <table class="adtm-table"><tr>
                    <td>
                        <label><?php echo esc_html__( 'Ad Source Domain', 'app-ads-txt' ); ?></label>
                        <div class="adtm-tooltip">
                            <span class="dashicons dashicons-editor-help"></span>
                            <span class="adtm-tooltiptext">
                                <?php echo esc_html__( 'The canonical domain name of the SSP, Exchange, system that bidders connect to (they publishes a document detailing what domain name to use).', 'app-ads-txt' ); ?>
                            </span>
                        </div>
                        <input class="repeat-el" type="text" value="" id="ads_txt_field_id[1][domain]" name="ads_txt_field_id[1][domain]" placeholder="<?php echo esc_attr__( 'Ad Source Domain', 'app-ads-txt' ); ?>">
                    </td>
                    <td>
                        <label><?php echo esc_html__( 'Publisher ID', 'app-ads-txt' ); ?></label>
                        <div class="adtm-tooltip">
                            <span class="dashicons dashicons-editor-help"></span>
                            <span class="adtm-tooltiptext">
                                <?php echo esc_html__( ' This must contain the same value used in transactions (i.e. OpenRTB bid requests) in the field specified by the SSP/exchange (For OpenRTB = publisher ID | For OpenDirect = publisher’s organization ID).', 'app-ads-txt' ); ?>
                            </span>
                        </div>
                        <input class="repeat-el" type="text" value="" id="ads_txt_field_id[1][pub]" name="ads_txt_field_id[1][pub]" placeholder="<?php echo esc_attr__( 'Publisher ID', 'app-ads-txt' ); ?>">
                    </td>
                    <td>
                        <label><?php echo esc_html__( 'Type of Relationship', 'app-ads-txt' ); ?></label>
                        <div class="adtm-tooltip">
                            <span class="dashicons dashicons-editor-help"></span>
                            <span class="adtm-tooltiptext">
                                <?php echo esc_html__( 'Your direct demand partners should be listed as “direct.” If your partners are using third-party resellers to sell your inventory, such providers should be listed as “reseller.” In any case, you should not add any provider to your ads-txt.txt file unless you or your partner have a direct relationship with them.', 'app-ads-txt' ); ?>
                            </span>
                        </div>
                        <select class="repeat-el" name="ads_txt_field_id[1][relation]">
                            <option value="" selected><?php echo esc_html__( 'Select Relationship', 'app-ads-txt' ); ?></option>
                            <option value="DIRECT"><?php echo esc_html__( 'Direct', 'app-ads-txt' ); ?></option>
                            <option value="RESELLER"><?php echo esc_html__( 'Reseller', 'app-ads-txt' ); ?></option>
                        </select>
                    </td>
                    <td>
                        <label><?php echo esc_html__( 'Ad Source ID', 'app-ads-txt' ); ?></label>
                        <div class="adtm-tooltip">
                            <span class="dashicons dashicons-editor-help"></span>
                            <span class="adtm-tooltiptext">
                                <?php echo esc_html__( 'An ID that uniquely identifies the advertising system within a certification authority.', 'app-ads-txt' ); ?>
                            </span>
                        </div>
                        <input class="repeat-el" type="text" value="" id="ads_txt_field_id[1][cert]" name="ads_txt_field_id[1][cert]" placeholder="<?php echo esc_attr__( 'Ad Source ID', 'app-ads-txt' ); ?>">
                    </td>
                </tr></table>

                <input type="hidden" class="repeat-el ad-field-number" name="ads_txt_field_id[1][number]" value="1">
                
            </div>

        </div>

    </div>

    <?php } ?>

</div>

<br>

<div class="adtm-row">
    <div class="adtm-block">

        <label><?php echo esc_html__( '(for expert) Copy-paste all rules if you already have them ready to use. Then save.', 'app-ads-txt' ); ?></label>
        
        <div class="adtm-tooltip">
            <span class="dashicons dashicons-editor-help"></span>
            <span class="adtm-tooltiptext">
                <?php echo esc_html__( 'Add more custom rules if you need them, otherwise, leave it blank.', 'app-ads-txt' ); ?>
            </span>
        </div>

        <textarea name="ads-txt-custom" rows="4" class="adtm-area" id="adtm-rules"><?php if(isset($adtm__options['ads-txt-custom']) && !empty($adtm__options['ads-txt-custom'])) echo esc_textarea( $adtm__options['ads-txt-custom'] ); ?></textarea>

    </div>
</div>
