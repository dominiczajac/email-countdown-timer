<?php
/** Accessible server-rendered admin view; included by Email_Countdown_Timer_Admin. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( ! current_user_can( 'manage_options' ) ) {
    return;
}
?>
<div class="wrap email-countdown-admin" data-ect-admin>
    <div class="ect-header">
        <div><h1><?php echo esc_html__( 'Tickloom Countdown Timers', 'tickloom-countdown-timers' ); ?></h1>
            <p><?php echo esc_html__( 'Create countdown images for your website and email campaigns.', 'tickloom-countdown-timers' ); ?></p></div>
        <nav aria-label="<?php echo esc_attr__( 'Countdown navigation', 'tickloom-countdown-timers' ); ?>">
            <a href="<?php echo esc_url( Email_Countdown_Timer_Admin::url() ); ?>"><?php echo esc_html__( 'Timers', 'tickloom-countdown-timers' ); ?></a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=email-countdown-timer-data' ) ); ?>"><?php echo esc_html__( 'Data Settings', 'tickloom-countdown-timers' ); ?></a>
            <a href="<?php echo esc_url( Email_Countdown_Timer_Status::url( true ) ); ?>"><?php esc_html_e( 'Troubleshooting', 'tickloom-countdown-timers' ); ?></a>
        </nav>
    </div>
    <?php $email_countdown_timer_messages = array( 'saved' => __( 'Timer saved.', 'tickloom-countdown-timers' ), 'deleted' => __( 'Timer deleted.', 'tickloom-countdown-timers' ), 'archived' => __( 'Timer archived. Existing website and email links still work.', 'tickloom-countdown-timers' ), 'restored' => __( 'Timer restored to the main list.', 'tickloom-countdown-timers' ) ); ?>
    <?php if ( isset( $email_countdown_timer_messages[ $email_countdown_timer_ui['status'] ] ) && empty( $email_countdown_timer_ui['errors'] ) ) : ?>
        <div class="notice notice-success"><p><?php echo esc_html( $email_countdown_timer_messages[ $email_countdown_timer_ui['status'] ] ); ?></p></div>
    <?php endif; ?>
    <?php if ( ! function_exists( 'imagecreatetruecolor' ) ) : ?>
        <div class="notice notice-error"><p><?php echo esc_html__( 'GD is unavailable. Settings can be saved, but image generation and geometry validation are unavailable until GD is enabled.', 'tickloom-countdown-timers' ); ?></p></div>
    <?php elseif ( 'editor' === $email_countdown_timer_ui['view'] && ( ! Email_Countdown_Timer_Config::fontPath( Email_Countdown_Timer_Admin::value( $email_countdown_timer_ui, 'font' ) ) || ! function_exists( 'imagettftext' ) || ! function_exists( 'imagettfbbox' ) ) ) : ?>
        <div class="notice notice-info"><p><?php echo esc_html__( 'The active renderer uses the bitmap fallback: fixed text sizes and printable ASCII labels. Select an available local TTF/OTF for scalable or multilingual text.', 'tickloom-countdown-timers' ); ?></p></div>
    <?php endif; ?>
    <?php if ( 'list' === $email_countdown_timer_ui['view'] ) : ?>
        <section class="ect-card" aria-labelledby="ect-quick-title">
            <h2 id="ect-quick-title"><?php echo esc_html__( 'Quick Create', 'tickloom-countdown-timers' ); ?></h2>
            <p><?php echo esc_html__( 'Choose a unique timer name, deadline and preset. Create the timer to get website and email embeds; you can fine-tune every setting afterwards.', 'tickloom-countdown-timers' ); ?></p>
            <?php Email_Countdown_Timer_Admin::quick_create_form(); ?>
        </section>
        <section class="ect-card" aria-labelledby="ect-list-title">
            <div class="ect-heading-row"><h2 id="ect-list-title"><?php echo esc_html__( 'Your Timers', 'tickloom-countdown-timers' ); ?></h2>
                <a class="button button-primary" href="<?php echo esc_url( Email_Countdown_Timer_Admin::url( array( 'view' => 'new' ) ) ); ?>"><?php echo esc_html__( 'Create Timer', 'tickloom-countdown-timers' ); ?></a></div>
            <nav class="ect-row-actions" aria-label="<?php echo esc_attr__( 'Campaign lists', 'tickloom-countdown-timers' ); ?>">
                <a href="<?php echo esc_url( Email_Countdown_Timer_Admin::url() ); ?>" <?php if ( 'active' === $email_countdown_timer_ui['filter'] ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( sprintf( /* translators: %d: number of unarchived timers. */ __( 'Timers (%d)', 'tickloom-countdown-timers' ), $email_countdown_timer_ui['active_count'] ) ); ?></a>
                <a href="<?php echo esc_url( Email_Countdown_Timer_Admin::url( array( 'filter' => 'archived' ) ) ); ?>" <?php if ( 'archived' === $email_countdown_timer_ui['filter'] ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( sprintf( /* translators: %d: number of archived timers. */ __( 'Archived (%d)', 'tickloom-countdown-timers' ), $email_countdown_timer_ui['archived_count'] ) ); ?></a>
            </nav>
            <p class="description"><?php echo esc_html__( 'Archiving hides a campaign from this list and the dashboard. Existing links and Gutenberg selections still work. Restore it from Archived; deletion remains a separate action.', 'tickloom-countdown-timers' ); ?></p>
            <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="ect-search">
                <input type="hidden" name="page" value="<?php echo esc_attr( Email_Countdown_Timer_Plugin::MENU_PAGE ); ?>">
                <input type="hidden" name="filter" value="<?php echo esc_attr( $email_countdown_timer_ui['filter'] ); ?>">
                <label for="ect-search"><?php echo esc_html__( 'Search names or timer IDs', 'tickloom-countdown-timers' ); ?></label>
                <div class="ect-inline"><input id="ect-search" name="s" type="search" value="<?php echo esc_attr( $email_countdown_timer_ui['search'] ); ?>"><button class="button" type="submit"><?php echo esc_html__( 'Search', 'tickloom-countdown-timers' ); ?></button></div>
            </form>
            <?php if ( empty( $email_countdown_timer_ui['timers'] ) ) : ?>
                <p class="ect-empty"><?php echo esc_html( '' !== $email_countdown_timer_ui['search'] ? __( 'No timers match this search.', 'tickloom-countdown-timers' ) : ( 'archived' === $email_countdown_timer_ui['filter'] ? __( 'No archived timers.', 'tickloom-countdown-timers' ) : __( 'No timers yet. Use Quick Create above, or open the full editor with Create Timer.', 'tickloom-countdown-timers' ) ) ); ?></p>
            <?php else : ?>
                <div class="ect-table-wrap" role="region" aria-labelledby="ect-list-title" tabindex="0">
                    <table class="widefat striped"><caption class="screen-reader-text"><?php echo esc_html__( 'Saved timers, deadlines and actions', 'tickloom-countdown-timers' ); ?></caption>
                        <thead><tr><th scope="col"><?php echo esc_html__( 'Timer name', 'tickloom-countdown-timers' ); ?></th><th scope="col"><?php echo esc_html__( 'Deadline / Time Zone', 'tickloom-countdown-timers' ); ?></th><th scope="col"><?php echo esc_html__( 'Status', 'tickloom-countdown-timers' ); ?></th><th scope="col"><?php echo esc_html__( 'Actions', 'tickloom-countdown-timers' ); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ( $email_countdown_timer_ui['timers'] as $email_countdown_timer_id => $email_countdown_timer_timer ) : ?>
                            <?php
                            try {
                                $email_countdown_timer_status = match ( $email_countdown_timer_timer['schedule_mode'] ?? '' ) {
                                    'evergreen' => __( 'Per browser', 'tickloom-countdown-timers' ),
                                    'shipping' => Email_Countdown_Timer_Config::shipping_state( $email_countdown_timer_timer, time() )['active']
                                        ? __( 'Dispatch window open', 'tickloom-countdown-timers' ) : __( 'Dispatch window closed', 'tickloom-countdown-timers' ),
                                    default => Email_Countdown_Timer_Config::deadline( $email_countdown_timer_timer ) > time()
                                        ? __( 'Active', 'tickloom-countdown-timers' ) : __( 'Expired', 'tickloom-countdown-timers' ),
                                };
                            } catch ( Exception $email_countdown_timer_exception ) {
                                $email_countdown_timer_status = __( 'Needs attention', 'tickloom-countdown-timers' );
                            }
                            if ( Email_Countdown_Timer_Admin::archived( $email_countdown_timer_timer ) ) {
                                $email_countdown_timer_status = __( 'Archived', 'tickloom-countdown-timers' );
                            }
                            $email_countdown_timer_edit_url = Email_Countdown_Timer_Admin::url( array( 'edit' => $email_countdown_timer_id ) );
                            ?>
                            <tr data-timer-key="<?php echo esc_attr( $email_countdown_timer_id ); ?>"><th scope="row"><?php echo esc_html( Email_Countdown_Timer_Admin::display_name( $email_countdown_timer_timer, (string) $email_countdown_timer_id, $email_countdown_timer_ui['name_collisions'] ) ); ?></th>
                                <td><?php echo esc_html( Email_Countdown_Timer_Admin::deadline_text( $email_countdown_timer_timer ) ); ?></td>
                                <td><span class="ect-badge"><?php echo esc_html( $email_countdown_timer_status ); ?></span></td>
                                <td><div class="ect-row-actions"><a class="button" href="<?php echo esc_url( $email_countdown_timer_edit_url ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: timer ID. */ __( 'Edit %s', 'tickloom-countdown-timers' ), Email_Countdown_Timer_Admin::display_name( $email_countdown_timer_timer, (string) $email_countdown_timer_id, $email_countdown_timer_ui['name_collisions'] ) ) ); ?>"><?php echo esc_html__( 'Edit', 'tickloom-countdown-timers' ); ?></a>
                                    <a href="<?php echo esc_url( $email_countdown_timer_edit_url . '#ect-embed' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: timer ID. */ __( 'Get embed code for %s', 'tickloom-countdown-timers' ), Email_Countdown_Timer_Admin::display_name( $email_countdown_timer_timer, (string) $email_countdown_timer_id, $email_countdown_timer_ui['name_collisions'] ) ) ); ?>"><?php echo esc_html__( 'Get Embed Code', 'tickloom-countdown-timers' ); ?></a>
                                    <a class="button" href="<?php echo esc_url( Email_Countdown_Timer_Admin::url( array( 'duplicate' => $email_countdown_timer_id ) ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: timer ID. */ __( 'Duplicate %s', 'tickloom-countdown-timers' ), Email_Countdown_Timer_Admin::display_name( $email_countdown_timer_timer, (string) $email_countdown_timer_id, $email_countdown_timer_ui['name_collisions'] ) ) ); ?>"><?php echo esc_html__( 'Duplicate', 'tickloom-countdown-timers' ); ?></a>
                                    <form method="post" action="<?php echo esc_url( Email_Countdown_Timer_Admin::url( array( 'filter' => $email_countdown_timer_ui['filter'] ) ) ); ?>">
                                        <?php wp_nonce_field( 'email_countdown_timer_admin' ); ?>
                                        <input type="hidden" name="timer_id" value="<?php echo esc_attr( $email_countdown_timer_id ); ?>">
                                        <input type="hidden" name="ecd_action" value="<?php echo esc_attr( 'archived' === $email_countdown_timer_ui['filter'] ? 'email_countdown_timer_restore' : 'email_countdown_timer_archive' ); ?>">
                                        <button type="submit" class="button" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: timer ID. */ 'archived' === $email_countdown_timer_ui['filter'] ? __( 'Restore %s', 'tickloom-countdown-timers' ) : __( 'Archive %s', 'tickloom-countdown-timers' ), Email_Countdown_Timer_Admin::display_name( $email_countdown_timer_timer, (string) $email_countdown_timer_id, $email_countdown_timer_ui['name_collisions'] ) ) ); ?>"><?php echo esc_html( 'archived' === $email_countdown_timer_ui['filter'] ? __( 'Restore', 'tickloom-countdown-timers' ) : __( 'Archive', 'tickloom-countdown-timers' ) ); ?></button>
                                    </form>
                                </div></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <nav class="ect-pagination" aria-label="<?php echo esc_attr__( 'Timer pages', 'tickloom-countdown-timers' ); ?>">
                    <span><?php echo esc_html( sprintf( /* translators: 1: current page, 2: total pages. */ __( 'Page %1$d of %2$d', 'tickloom-countdown-timers' ), $email_countdown_timer_ui['page'], $email_countdown_timer_ui['pages'] ) ); ?></span>
                    <?php if ( $email_countdown_timer_ui['page'] > 1 ) : ?><a class="button" href="<?php echo esc_url( Email_Countdown_Timer_Admin::url( array( 'filter' => $email_countdown_timer_ui['filter'], 's' => $email_countdown_timer_ui['search'], 'paged' => $email_countdown_timer_ui['page'] - 1 ) ) ); ?>"><?php echo esc_html__( 'Previous', 'tickloom-countdown-timers' ); ?></a><?php endif; ?>
                    <?php if ( $email_countdown_timer_ui['page'] < $email_countdown_timer_ui['pages'] ) : ?><a class="button" href="<?php echo esc_url( Email_Countdown_Timer_Admin::url( array( 'filter' => $email_countdown_timer_ui['filter'], 's' => $email_countdown_timer_ui['search'], 'paged' => $email_countdown_timer_ui['page'] + 1 ) ) ); ?>"><?php echo esc_html__( 'Next', 'tickloom-countdown-timers' ); ?></a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    <?php else : ?>
        <?php if ( '' !== $email_countdown_timer_ui['duplicate_source'] ) : ?>
            <div class="notice notice-info"><p><?php echo esc_html( sprintf( /* translators: %s: source timer ID. */ __( 'Copying %s into a new, unsaved campaign. Review the new ID and deadline, then create it. The original campaign is unchanged.', 'tickloom-countdown-timers' ), $email_countdown_timer_ui['duplicate_source'] ) ); ?></p></div>
        <?php elseif ( $email_countdown_timer_ui['saved'] && Email_Countdown_Timer_Admin::archived( $email_countdown_timer_ui['saved'] ) ) : ?>
            <div class="notice notice-info"><p><?php echo esc_html__( 'This campaign is archived. Existing links still work. Saving changes keeps it archived; restore it from the Archived list.', 'tickloom-countdown-timers' ); ?></p></div>
        <?php endif; ?>
        <div class="ect-heading-row"><h2><?php echo esc_html( '' === $email_countdown_timer_ui['original'] ? __( 'New Timer', 'tickloom-countdown-timers' ) : sprintf( /* translators: %s: timer ID. */ __( 'Edit timer: %s', 'tickloom-countdown-timers' ), Email_Countdown_Timer_Admin::display_name( $email_countdown_timer_ui['saved'] ?? $email_countdown_timer_ui['data'], $email_countdown_timer_ui['original'], $email_countdown_timer_ui['name_collisions'] ) ) ); ?></h2>
</div>
        <div id="ect-errors" class="notice notice-error" tabindex="-1" <?php if ( empty( $email_countdown_timer_ui['errors'] ) ) : ?>hidden<?php endif; ?>>
            <h3><?php echo esc_html__( 'Review the following fields. Your changes have not been saved.', 'tickloom-countdown-timers' ); ?></h3>
            <ul><?php foreach ( $email_countdown_timer_ui['errors'] as $email_countdown_timer_key => $email_countdown_timer_error ) : ?><li><a href="#ect-<?php echo esc_attr( in_array( $email_countdown_timer_key, array( 'form', 'timer_id' ), true ) ? 'campaign_name' : $email_countdown_timer_key ); ?>"><?php echo esc_html( $email_countdown_timer_error ); ?></a></li><?php endforeach; ?></ul>
        </div>
        <div class="ect-editor-grid">
            <div>
                <form method="post" action="<?php echo esc_url( Email_Countdown_Timer_Admin::url( '' !== $email_countdown_timer_ui['original'] ? array( 'edit' => $email_countdown_timer_ui['original'] ) : array( 'view' => 'new' ) ) ); ?>" id="ect-editor">
                    <input type="hidden" name="ecd_action" value="email_countdown_timer_save">
                    <input type="hidden" name="original_id" value="<?php echo esc_attr( $email_countdown_timer_ui['original'] ); ?>">
                    <input type="hidden" name="name_workflow" value="1">
                    <?php wp_nonce_field( 'email_countdown_timer_admin' ); ?>
                    <?php Email_Countdown_Timer_Admin_Suite::tabs( array(
                        'tickloom-panel-general' => __( 'General', 'tickloom-countdown-timers' ),
                        'tickloom-panel-appearance' => __( 'Appearance', 'tickloom-countdown-timers' ),
                        'tickloom-panel-after' => __( 'After Countdown', 'tickloom-countdown-timers' ),
                        'tickloom-panel-website' => __( 'Prefix / Suffix text', 'tickloom-countdown-timers' ),
                        'tickloom-panel-rules' => __( 'Display rules', 'tickloom-countdown-timers' ),
                        'tickloom-panel-woocommerce' => __( 'WooCommerce', 'tickloom-countdown-timers' ),
                    ) ); ?>
                    <div id="tickloom-panel-general" data-tickloom-panel>
                    <section class="ect-card" aria-labelledby="ect-schedule-title"><h3 id="ect-schedule-title"><?php echo esc_html__( 'Schedule', 'tickloom-countdown-timers' ); ?></h3>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'campaign_name', __( 'Timer name', 'tickloom-countdown-timers' ), 'text', __( 'For your administration only. Not used in public images, embeds or the generated ID. Up to 200 bytes.', 'tickloom-countdown-timers' ), array( 'maxlength' => '200', 'required' => 'required' ) ); ?>
                        <input id="ect-timer_id" name="timer_id" type="hidden" readonly value="<?php echo esc_attr( $email_countdown_timer_ui['id'] ); ?>">
                        <?php $email_countdown_timer_ui['data']['deadline'] = str_replace( ' ', 'T', Email_Countdown_Timer_Admin::value( $email_countdown_timer_ui, 'deadline' ) ); ?>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'deadline', __( 'Deadline', 'tickloom-countdown-timers' ), isset( $email_countdown_timer_ui['errors']['deadline'] ) ? 'text' : 'datetime-local', __( 'Fixed deadline, first recurring deadline, or planned email send time, in the time zone below.', 'tickloom-countdown-timers' ), array( 'step' => '1' ) ); ?>
                        <div class="ect-field">
                            <label for="ect-schedule_mode"><?php echo esc_html__( 'Timing mode', 'tickloom-countdown-timers' ); ?></label>
                            <select id="ect-schedule_mode" name="schedule_mode" aria-describedby="ect-error-schedule_mode">
                                <?php foreach ( array(
                                    'fixed' => __( 'Fixed deadline', 'tickloom-countdown-timers' ),
                                    'repeat' => __( 'Recurring deadline', 'tickloom-countdown-timers' ),
                                    'dates' => __( 'List of deadlines', 'tickloom-countdown-timers' ),
                                    'evergreen' => __( 'Evergreen per browser (website block or shortcode)', 'tickloom-countdown-timers' ),
                                    'shipping' => __( 'Shipping cutoff (website)', 'tickloom-countdown-timers' ),
                                    'sent' => __( 'Duration from planned email send time', 'tickloom-countdown-timers' ),
                                ) as $email_countdown_timer_key => $email_countdown_timer_label ) : ?>
                                    <option value="<?php echo esc_attr( $email_countdown_timer_key ); ?>" <?php selected( Email_Countdown_Timer_Admin::value( $email_countdown_timer_ui, 'schedule_mode' ), $email_countdown_timer_key ); ?>><?php echo esc_html( $email_countdown_timer_label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="ect-error" id="ect-error-schedule_mode"><?php echo esc_html( $email_countdown_timer_ui['errors']['schedule_mode'] ?? '' ); ?></p>
                        </div>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'repeat_every_days', __( 'Repeat every (days)', 'tickloom-countdown-timers' ), 'number', __( 'For recurring deadlines, repeat at the same local time after this many calendar days.', 'tickloom-countdown-timers' ), array( 'min' => '1', 'max' => '365' ) ); ?>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'deadline_list', __( 'Deadline list', 'tickloom-countdown-timers' ), 'text', __( 'For a list, enter up to 32 dates separated by commas, for example 2027-01-15 18:00, 2027-01-31 18:00.', 'tickloom-countdown-timers' ), array( 'maxlength' => '1024' ) ); ?>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'duration_minutes', __( 'Duration (minutes)', 'tickloom-countdown-timers' ), 'number', __( 'For evergreen timers and timers based on the planned send time. Evergreen starts when the timer is first shown in this browser.', 'tickloom-countdown-timers' ), array( 'min' => '1', 'max' => '43200' ) ); ?>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'shipping_cutoff', __( 'Shipping cutoff', 'tickloom-countdown-timers' ), 'time', __( 'The default preset is 14:00, Monday through Friday, in the selected time zone.', 'tickloom-countdown-timers' ) ); ?>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'shipping_days', __( 'Shipping weekdays', 'tickloom-countdown-timers' ), 'text', __( 'Enter numbers separated by commas. Monday is 1 and Sunday is 7.', 'tickloom-countdown-timers' ), array( 'maxlength' => '20' ) ); ?>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'shipping_holidays', __( 'Holidays and closures', 'tickloom-countdown-timers' ), 'text', __( 'Optional local dates separated by commas, such as 2027-01-01. No country calendar is added automatically.', 'tickloom-countdown-timers' ), array( 'maxlength' => '2048' ) ); ?>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'shipping_exceptions', __( 'Special shipping cutoffs', 'tickloom-countdown-timers' ), 'text', __( 'Optional date and time pairs such as 2027-01-02=11:00. They override holidays and weekends.', 'tickloom-countdown-timers' ), array( 'maxlength' => '2048' ) ); ?>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'shipping_closed_text', __( 'After-cutoff message', 'tickloom-countdown-timers' ), 'text', __( 'Shown after cutoff and on closed days. This timer does not promise a delivery date or change WooCommerce.', 'tickloom-countdown-timers' ), array( 'maxlength' => '240' ) ); ?>
                        <?php Email_Countdown_Timer_Admin::timezone_input( 'ect-tz', Email_Countdown_Timer_Admin::value( $email_countdown_timer_ui, 'tz' ), $email_countdown_timer_ui['errors']['tz'] ?? '' ); ?>
                        <?php if ( '' === $email_countdown_timer_ui['original'] && '' === $email_countdown_timer_ui['duplicate_source'] && empty( $email_countdown_timer_ui['errors'] ) ) : ?><input type="hidden" data-ect-auto-timezone="ect-tz"><?php endif; ?>
                        <label class="ect-check"><input id="ect-hide_days" aria-describedby="ect-error-hide_days" type="checkbox" name="hide_days" value="1" <?php checked( ! empty( $email_countdown_timer_ui['data']['hide_days'] ) ); ?>><?php echo esc_html__( 'Hide days when fewer than 24 hours remain', 'tickloom-countdown-timers' ); ?></label>
                        <p class="ect-error" id="ect-error-hide_days"><?php echo esc_html( $email_countdown_timer_ui['errors']['hide_days'] ?? '' ); ?></p>
                    </section>
                    </div>
                    <div id="tickloom-panel-appearance" data-tickloom-panel>
                    <section class="ect-card" aria-labelledby="ect-appearance-title"><h3 id="ect-appearance-title"><?php echo esc_html__( 'Appearance', 'tickloom-countdown-timers' ); ?></h3>
                        <div data-ect-presets hidden>
                            <p class="description"><?php echo esc_html__( 'Presets apply colors and an available included font. Review the fields and save explicitly. If the preset font or FreeType is unavailable, your selected font is kept.', 'tickloom-countdown-timers' ); ?></p>
                            <div class="ect-inline" role="group" aria-label="<?php echo esc_attr__( 'Appearance presets', 'tickloom-countdown-timers' ); ?>">
                                <?php foreach ( Email_Countdown_Timer_Admin::presets() as $email_countdown_timer_key => $email_countdown_timer_preset ) : ?>
                                    <button class="button" type="button" data-ect-preset="<?php echo esc_attr( $email_countdown_timer_key ); ?>" data-bg="<?php echo esc_attr( $email_countdown_timer_preset['bg'] ); ?>" data-dc="<?php echo esc_attr( $email_countdown_timer_preset['dc'] ); ?>" data-lc="<?php echo esc_attr( $email_countdown_timer_preset['lc'] ); ?>" data-font="<?php echo esc_attr( Email_Countdown_Timer_Admin::preset_font( $email_countdown_timer_preset ) ); ?>"><?php echo esc_html( $email_countdown_timer_preset['label'] ); ?></button>
                                <?php endforeach; ?>
                            </div>
                            <p class="description" data-ect-preset-result role="status" aria-live="polite" data-applied="<?php echo esc_attr__( 'Preset applied. Review the fields and save explicitly.', 'tickloom-countdown-timers' ); ?>"></p>
                            <div class="ect-field" data-ect-custom-preset-list hidden>
                                <label for="ect-custom-preset"><?php esc_html_e( 'Saved preset', 'tickloom-countdown-timers' ); ?></label>
                                <div class="ect-inline">
                                    <select id="ect-custom-preset">
                                        <option value=""><?php esc_html_e( 'Choose a saved preset', 'tickloom-countdown-timers' ); ?></option>
                                        <?php foreach ( Email_Countdown_Timer_Presets::all() as $email_countdown_timer_preset_id => $email_countdown_timer_custom ) : ?>
                                            <option value="<?php echo esc_attr( $email_countdown_timer_preset_id ); ?>" data-settings="<?php echo esc_attr( wp_json_encode( $email_countdown_timer_custom['settings'] ) ); ?>"><?php echo esc_html( $email_countdown_timer_custom['label'] ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="button" type="button" id="ect-apply-custom-preset" disabled><?php esc_html_e( 'Apply Preset', 'tickloom-countdown-timers' ); ?></button>
                                    <button class="button" type="button" id="ect-remove-custom-preset" data-confirm="<?php echo esc_attr__( 'Remove this preset? Existing timers will not be changed.', 'tickloom-countdown-timers' ); ?>" disabled><?php esc_html_e( 'Remove Preset', 'tickloom-countdown-timers' ); ?></button>
                                </div>
                                <span class="description"><?php esc_html_e( 'Applies appearance and labels only. Save the timer separately to keep those changes.', 'tickloom-countdown-timers' ); ?></span>
                                <p class="description" data-ect-custom-preset-list-status role="status"></p>
                            </div>
                        </div>
                        <fieldset><legend><?php echo esc_html__( 'Colors', 'tickloom-countdown-timers' ); ?></legend><div class="ect-colors">
                        <?php foreach ( array( 'bg' => __( 'Background', 'tickloom-countdown-timers' ), 'dc' => __( 'Digits', 'tickloom-countdown-timers' ), 'lc' => __( 'Labels', 'tickloom-countdown-timers' ) ) as $email_countdown_timer_key => $email_countdown_timer_label ) : ?>
                            <div class="ect-color-control">
                                <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, $email_countdown_timer_key,
                                    sprintf( /* translators: %s: color role. */ __( '%s HEX', 'tickloom-countdown-timers' ), $email_countdown_timer_label ),
                                    'text', __( '3 or 6 hexadecimal digits. The # is optional.', 'tickloom-countdown-timers' ),
                                    array( 'pattern' => '#?([a-fA-F0-9]{3}|[a-fA-F0-9]{6})', 'required' => 'required' ) ); ?>
                                <label hidden data-ect-picker>
                                    <span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: color role. */ __( 'Choose %s color', 'tickloom-countdown-timers' ), $email_countdown_timer_label ) ); ?></span>
                                    <input type="color" data-color-for="ect-<?php echo esc_attr( $email_countdown_timer_key ); ?>" value="#000000">
                                </label>
                            </div>
                        <?php endforeach; ?>
                        </div></fieldset>
                        <p id="ect-contrast" class="description" hidden data-template="<?php echo esc_attr__( 'Contrast on background: digits {digits}:1; labels {labels}:1. Aim for at least 4.5:1. Colors are not changed automatically.', 'tickloom-countdown-timers' ); ?>"></p>
                        <details class="ect-disclosure" data-ect-disclosure open><summary><?php echo esc_html__( 'Typography and Size', 'tickloom-countdown-timers' ); ?></summary><div>
                            <div class="ect-field"><label for="ect-font"><?php echo esc_html__( 'Font', 'tickloom-countdown-timers' ); ?></label>
                                <?php $email_countdown_timer_fonts = Email_Countdown_Timer_Config::fonts(); $email_countdown_timer_font = Email_Countdown_Timer_Admin::value( $email_countdown_timer_ui, 'font' ); ?>
                                <select id="ect-font" name="font" aria-describedby="ect-help-font ect-error-font" <?php if ( isset( $email_countdown_timer_ui['errors']['font'] ) ) : ?>aria-invalid="true"<?php endif; ?>><option value=""><?php echo esc_html__( 'Default bitmap font', 'tickloom-countdown-timers' ); ?></option>
                                    <?php if ( '' !== $email_countdown_timer_font && ! in_array( $email_countdown_timer_font, $email_countdown_timer_fonts, true ) ) : ?><option value="<?php echo esc_attr( $email_countdown_timer_font ); ?>" selected><?php echo esc_html( sprintf( /* translators: %s: missing font filename. */ __( 'Unavailable: %s (keep saved value)', 'tickloom-countdown-timers' ), $email_countdown_timer_font ) ); ?></option><?php endif; ?>
                                    <?php foreach ( $email_countdown_timer_fonts as $email_countdown_timer_file ) : ?><option value="<?php echo esc_attr( $email_countdown_timer_file ); ?>" <?php selected( $email_countdown_timer_font, $email_countdown_timer_file ); ?>><?php echo esc_html( Email_Countdown_Timer_Fonts::label( $email_countdown_timer_file ) ); ?></option><?php endforeach; ?>
                                </select><p id="ect-help-font" class="description"><?php echo esc_html__( 'Five faces are included locally: Lato Regular, IBM Plex Mono Regular, Barlow Condensed Regular and Black (900), and Crimson Text Regular. Select a face and save to use scalable text. FreeType is required. Keep your own licensed TTF/OTF files in the persistent directory shown in Data Settings. Bitmap fallback has fixed sizes and printable ASCII labels only.', 'tickloom-countdown-timers' ); ?></p><p class="ect-error" id="ect-error-font"><?php echo esc_html( $email_countdown_timer_ui['errors']['font'] ?? '' ); ?></p></div>
                            <div class="ect-two-fields">
                                <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'size_digit', __( 'Digit Size (px)', 'tickloom-countdown-timers' ), 'number', __( 'Applies to a local TTF/OTF font.', 'tickloom-countdown-timers' ), array( 'min' => '1', 'max' => '200', 'required' => 'required' ) ); ?>
                                <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'size_label', __( 'Label Size (px)', 'tickloom-countdown-timers' ), 'number', __( 'Applies to a local TTF/OTF font.', 'tickloom-countdown-timers' ), array( 'min' => '1', 'max' => '100', 'required' => 'required' ) ); ?>
                            </div>
                            <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'fixed_width', __( 'Minimum Image Width (px)', 'tickloom-countdown-timers' ), 'number', __( '0 means automatic. This sets a minimum width, not image scaling. Height follows content with padding.', 'tickloom-countdown-timers' ), array( 'min' => '0', 'max' => '4000', 'required' => 'required' ) ); ?>
                        </div></details>
                        <details class="ect-disclosure" data-ect-disclosure open><summary><?php echo esc_html__( 'Custom Labels', 'tickloom-countdown-timers' ); ?></summary><div>
                            <div data-ect-label-presets hidden>
                                <label for="ect-label-language"><?php echo esc_html__( 'Countdown label language', 'tickloom-countdown-timers' ); ?></label>
                                <div class="ect-inline"><select id="ect-label-language" aria-describedby="ect-label-language-help">
                                    <option value=""><?php echo esc_html__( 'Choose a label preset', 'tickloom-countdown-timers' ); ?></option>
                                    <?php foreach ( Email_Countdown_Timer_Admin::label_presets() as $email_countdown_timer_language => $email_countdown_timer_label_preset ) : ?>
                                        <option value="<?php echo esc_attr( $email_countdown_timer_language ); ?>" data-labels="<?php echo esc_attr( wp_json_encode( $email_countdown_timer_label_preset['labels'] ) ); ?>"><?php echo esc_html( $email_countdown_timer_label_preset['label'] ); ?></option>
                                    <?php endforeach; ?>
                                </select><button id="ect-apply-labels" class="button" type="button" disabled><?php echo esc_html__( 'Apply label preset', 'tickloom-countdown-timers' ); ?></button></div>
                                <p class="description" id="ect-label-language-help"><?php echo esc_html__( 'Apply replaces only the four label fields. Review and save to keep the changes. Existing labels never follow the admin language. Accents require an appropriate local font; bitmap supports printable ASCII only.', 'tickloom-countdown-timers' ); ?></p>
                                <p data-ect-label-result role="status" aria-live="polite" data-applied="<?php echo esc_attr__( 'Labels applied. Review the text and save to keep these changes.', 'tickloom-countdown-timers' ); ?>"></p>
                            </div>
                            <div class="ect-two-fields">
                            <?php foreach ( array( 'label_d' => __( 'Days', 'tickloom-countdown-timers' ), 'label_h' => __( 'Hours', 'tickloom-countdown-timers' ), 'label_m' => __( 'Minutes', 'tickloom-countdown-timers' ), 'label_s' => __( 'Seconds', 'tickloom-countdown-timers' ) ) as $email_countdown_timer_key => $email_countdown_timer_label ) : ?>
                                <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, $email_countdown_timer_key, $email_countdown_timer_label, 'text', __( 'An empty label is allowed. Maximum 256 bytes.', 'tickloom-countdown-timers' ) ); ?>
                            <?php endforeach; ?>
                            </div>
                        </div></details>
                    </section>
                    </div>
                    <div id="tickloom-panel-after" data-tickloom-panel>
                    <section class="ect-card" aria-labelledby="ect-after-title"><h3 id="ect-after-title"><?php echo esc_html__( 'After Countdown', 'tickloom-countdown-timers' ); ?></h3>
                        <input type="hidden" name="website_hide_expired" value="0">
                        <label class="ect-check"><input type="checkbox" name="website_hide_expired" value="1" <?php checked( '1', Email_Countdown_Timer_Admin::value( $email_countdown_timer_ui, 'website_hide_expired' ) ); ?>>
                            <?php esc_html_e( 'Hide the website timer, prefix and suffix when the countdown ends', 'tickloom-countdown-timers' ); ?>
                        </label>
                        <p class="description"><?php esc_html_e( 'Applies to WordPress blocks and shortcodes after the final deadline. Clear this option to show zero or the end image instead. Recurring timers continue to the next date. Shipping cutoffs keep their closed message. Email images and external frames are unchanged.', 'tickloom-countdown-timers' ); ?></p>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'expiry_image_id', __( 'End image attachment ID', 'tickloom-countdown-timers' ), 'number', __( 'Optional. Choose an image from this site’s Media Library, or enter its attachment ID. Use 0 to keep the zero countdown. Local JPEG, PNG, GIF or WebP only, up to 4 MiB / 4 million pixels. Animated source files use their first frame.', 'tickloom-countdown-timers' ), array( 'min' => '0', 'step' => '1' ) ); ?>
                        <div class="ect-inline" data-ect-end-tools hidden>
                            <button type="button" class="button" id="ect-end-choose" data-add-image="<?php esc_attr_e( 'Add image', 'tickloom-countdown-timers' ); ?>" data-title="<?php echo esc_attr__( 'Choose an End Image', 'tickloom-countdown-timers' ); ?>" data-select="<?php echo esc_attr__( 'Use This Image', 'tickloom-countdown-timers' ); ?>"><?php echo esc_html__( 'Choose Image', 'tickloom-countdown-timers' ); ?></button>
                            <button type="button" class="button" id="ect-end-remove"><?php echo esc_html__( 'Remove End Image', 'tickloom-countdown-timers' ); ?></button>
                        </div>
                        <p id="ect-end-status" role="status" data-selected="<?php echo esc_attr__( 'Image selected. Save the timer to apply it.', 'tickloom-countdown-timers' ); ?>" data-removed="<?php echo esc_attr__( 'End image removed. Save the timer to apply this change.', 'tickloom-countdown-timers' ); ?>"></p>
                        <p class="description"><?php echo esc_html__( 'Choose a public image: Media Library and end-only timer URLs can expose it before the deadline. Standard image/email output switches at expiry. It is fitted to the timer canvas without stretching; use a similar aspect ratio for a readable result. New expired requests and GIF frames crossing the deadline show it. Email caches can retain an earlier image; a GIF already frozen after its 60 seconds cannot refresh itself. Keep the deadline in text and choose alt text suitable for both states.', 'tickloom-countdown-timers' ); ?></p>
                    </section>
                    <section class="ect-card" aria-labelledby="ect-accessibility-title"><h3 id="ect-accessibility-title"><?php echo esc_html__( 'Accessibility', 'tickloom-countdown-timers' ); ?></h3>
                        <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'alt', __( 'Image alternative text (alt)', 'tickloom-countdown-timers' ), 'text', __( 'Describe the timer purpose, not its changing seconds. Used by the website shortcode and new Email HTML. Leave empty only when nearby text provides the same information. Save, then copy updated HTML; already sent emails cannot be changed. Maximum 1000 bytes.', 'tickloom-countdown-timers' ) ); ?>
                    </section>
                    </div>
                    <div id="tickloom-panel-website" data-tickloom-panel>
                        <section class="ect-card"><h3><?php esc_html_e( 'Prefix / Suffix text', 'tickloom-countdown-timers' ); ?></h3>
                            <p><?php esc_html_e( 'Add optional text beside your WordPress timer on desktop and above and below it on mobile. Use images from the local Media Library. Email images and external frames do not include this text.', 'tickloom-countdown-timers' ); ?></p>
                            <?php Email_Countdown_Timer_Admin::website_fields( $email_countdown_timer_ui ); ?>
                        </section>
                    </div>
                    <div id="tickloom-panel-rules" data-tickloom-panel>
                        <section class="ect-card"><h3><?php esc_html_e( 'Display rules', 'tickloom-countdown-timers' ); ?></h3>
                            <p id="ect-website-rules-help"><?php esc_html_e( 'Rules control where an existing WordPress block or shortcode appears. Enter one rule per line in either box. Leave Include empty to allow every placement, or match any one of its lines. A matching Exclude line always hides the timer and both texts.', 'tickloom-countdown-timers' ); ?></p>
                            <ul class="ect-rule-examples">
                                <li><code>123</code> — <?php esc_html_e( 'The ID of a single post or page. A plain WordPress URL ending in ?p=123 or ?page_id=123 also works.', 'tickloom-countdown-timers' ); ?></li>
                                <li><code><?php echo esc_html( home_url( '/sale/?utm_source=email' ) ); ?></code> — <?php esc_html_e( 'Paste a full URL from this site. Tracking parameters and fragments are ignored. Paths must include any site subdirectory.', 'tickloom-countdown-timers' ); ?></li>
                                <li><code>/sale</code> <?php esc_html_e( 'or', 'tickloom-countdown-timers' ); ?> <code>exact /sale</code> — <?php esc_html_e( 'Only this path, with or without a trailing slash.', 'tickloom-countdown-timers' ); ?></li>
                                <li><code>prefix /shop</code> — <?php esc_html_e( 'Matches /shop and /shop/shoes. It skips /shopping. To hide one branch, add prefix /shop/outlet to Exclude.', 'tickloom-countdown-timers' ); ?></li>
                                <li><code>regex ^/offers/[a-z-]+$</code> — <?php esc_html_e( 'Matches /offers/summer-sale. The ^ marks the start of the path, [a-z-]+ matches one or more lowercase letters or hyphens, and $ marks the end. Without anchors a pattern can match part of the path.', 'tickloom-countdown-timers' ); ?></li>
                            </ul>
                            <p class="description"><?php esc_html_e( 'Use lowercase rule names. Regular expressions match the decoded path without the query, fragment or final slash. They are case-sensitive in both lists. Omit surrounding delimiters and flags. Up to 8 expressions per box, 240 bytes each. Lookarounds, backreferences and inline options are unsupported. For exact and prefix rules, includes respect case and exclusions ignore case.', 'tickloom-countdown-timers' ); ?></p>
                            <?php Email_Countdown_Timer_Admin::website_rules( $email_countdown_timer_ui ); ?>
                        </section>
                    </div>
                    <div id="tickloom-panel-woocommerce" data-tickloom-panel>
                    <section class="ect-card"><h3><?php echo esc_html__( 'WooCommerce', 'tickloom-countdown-timers' ); ?></h3>
                        <?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
                            <p class="description"><?php echo esc_html__( 'Activate WooCommerce to link a timer to a coupon.', 'tickloom-countdown-timers' ); ?></p>
                        <?php endif; ?>
                        <?php if ( class_exists( 'WooCommerce' ) || (int) Email_Countdown_Timer_Admin::value( $email_countdown_timer_ui, 'coupon_id' ) > 0 ) : ?>
                            <?php Email_Countdown_Timer_Admin::input( $email_countdown_timer_ui, 'coupon_id', __( 'WooCommerce coupon ID', 'tickloom-countdown-timers' ), 'number', __( 'Optional. WooCommerce stops accepting this coupon at the fixed deadline or when the duration from the planned send time ends. Enter 0 to unlink it.', 'tickloom-countdown-timers' ), array( 'min' => '0' ) ); ?>
                        <?php endif; ?>
                        <?php if ( class_exists( 'WooCommerce' ) ) : ?>
                            <p class="description"><?php echo esc_html__( 'For an automatic sale countdown, edit a simple product and enable Show Tickloom sale countdown in Product data → General, where the sale dates are set.', 'tickloom-countdown-timers' ); ?></p>
                        <?php endif; ?>
                    </section>
                    </div>
                    <div class="ect-save-row">
                        <button type="submit" class="button button-primary"><?php echo esc_html( '' !== $email_countdown_timer_ui['original'] ? __( 'Save Changes', 'tickloom-countdown-timers' ) : __( 'Create Timer', 'tickloom-countdown-timers' ) ); ?></button>
                        <div class="ect-inline" data-ect-custom-preset-controls hidden
                            data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
                            data-action="<?php echo esc_attr( Email_Countdown_Timer_Presets::ACTION ); ?>"
                            data-nonce="<?php echo esc_attr( wp_create_nonce( Email_Countdown_Timer_Presets::ACTION ) ); ?>"
                            data-name-required="<?php echo esc_attr__( 'Enter a preset name.', 'tickloom-countdown-timers' ); ?>"
                            data-name-too-long="<?php echo esc_attr__( 'The preset name exceeds 80 bytes. Enter a shorter name.', 'tickloom-countdown-timers' ); ?>"
                            data-failed="<?php echo esc_attr__( 'The preset change could not be confirmed. Check your connection and try again.', 'tickloom-countdown-timers' ); ?>">
                            <label for="ect-preset-name"><?php esc_html_e( 'Preset name', 'tickloom-countdown-timers' ); ?></label>
                            <input id="ect-preset-name" type="text" maxlength="<?php echo esc_attr( (string) Email_Countdown_Timer_Presets::MAX_NAME_BYTES ); ?>" aria-describedby="ect-custom-preset-status">
                            <button class="button" type="button" id="ect-save-custom-preset"><?php esc_html_e( 'Save as Preset', 'tickloom-countdown-timers' ); ?></button>
                        </div>
                        <a class="button" href="<?php echo esc_url( Email_Countdown_Timer_Admin::url() ); ?>"><?php echo esc_html__( 'Back to Timers', 'tickloom-countdown-timers' ); ?></a>
                        <span class="description" id="ect-custom-preset-status" role="status"></span>
                    </div>
                </form>
                <?php if ( $email_countdown_timer_ui['saved'] ) : ?>
                    <details class="ect-card ect-danger"><summary><?php echo esc_html__( 'Delete Timer', 'tickloom-countdown-timers' ); ?></summary>
                        <form method="post" action="<?php echo esc_url( Email_Countdown_Timer_Admin::url( array( 'edit' => $email_countdown_timer_ui['original'] ) ) ); ?>" id="ect-delete">
                            <input type="hidden" name="ecd_action" value="email_countdown_timer_delete"><input type="hidden" name="timer_id" value="<?php echo esc_attr( $email_countdown_timer_ui['original'] ); ?>"><?php wp_nonce_field( 'email_countdown_timer_admin' ); ?>
                            <p><?php echo esc_html( sprintf( /* translators: %s: timer ID. */ __( 'Permanently delete %s? Existing emails and pages using this timer will stop receiving countdown images.', 'tickloom-countdown-timers' ), Email_Countdown_Timer_Admin::display_name( $email_countdown_timer_ui['saved'] ?? array(), $email_countdown_timer_ui['original'], $email_countdown_timer_ui['name_collisions'] ) ) ); ?></p>
                            <?php if ( ! empty( $email_countdown_timer_ui['saved']['coupon_id'] ) ) : ?><p><?php echo esc_html__( 'Deleting this timer also removes its linked WooCommerce coupon expiry rule.', 'tickloom-countdown-timers' ); ?></p><?php endif; ?>
                            <label class="ect-check"><input name="confirm_delete" type="checkbox" value="1" required><?php echo esc_html__( 'I understand this cannot be undone.', 'tickloom-countdown-timers' ); ?></label>
                            <button type="submit" class="button ect-delete-button"><?php echo esc_html__( 'Delete permanently', 'tickloom-countdown-timers' ); ?></button>
                        </form>
                    </details>
                <?php endif; ?>
            </div>
            <aside aria-label="<?php echo esc_attr__( 'Preview and embedding', 'tickloom-countdown-timers' ); ?>">
                <section class="ect-card">
                    <?php Email_Countdown_Timer_Design_Preview::panel( 'ect-editor', array( array( 'action', 'email_countdown_timer_design_preview' ) ), array(
                        'tickloom_preview_surface' => array( __( 'Format', 'tickloom-countdown-timers' ), array(
                            'website' => __( 'Website', 'tickloom-countdown-timers' ),
                            'email' => __( 'Email image', 'tickloom-countdown-timers' ),
                        ) ),
                        'tickloom_preview_sample' => array( __( 'Timing', 'tickloom-countdown-timers' ), array(
                            'current' => __( 'Current timing', 'tickloom-countdown-timers' ),
                            'under-day' => __( 'Under 24 hours', 'tickloom-countdown-timers' ),
                            'expired' => __( 'Expired', 'tickloom-countdown-timers' ),
                        ) ),
                    ), implode( ' ', array_merge( array_keys( Email_Countdown_Timer_Admin::defaults() ), array( '_wpnonce', 'website_prefix', 'website_suffix', 'website_hide_expired' ) ) ) ); ?>
                    <?php if ( $email_countdown_timer_ui['saved'] ) : ?>
                        <details id="ect-saved-preview"><summary><?php esc_html_e( 'Compare with saved version', 'tickloom-countdown-timers' ); ?></summary>
                        <?php if ( 'shipping' === ( $email_countdown_timer_ui['saved']['schedule_mode'] ?? '' ) ) : ?>
                            <?php require_once __DIR__ . '/class-email-countdown-timer-live.php'; Email_Countdown_Timer_Live::print_shipping( $email_countdown_timer_ui['original'], $email_countdown_timer_ui['saved'] ); ?>
                        <?php else : ?>
                        <?php $email_countdown_timer_frame_size = Email_Countdown_Timer_Frame::dimensions($email_countdown_timer_ui['saved']); ?>
                        <?php ob_start(); ?>
                        <iframe id="ect-preview" loading="lazy" src="<?php echo esc_url(Email_Countdown_Timer_Frame::url($email_countdown_timer_ui['original'])); ?>" title="<?php echo esc_attr__('Saved countdown preview','tickloom-countdown-timers'); ?>" width="<?php echo esc_attr((string)$email_countdown_timer_frame_size['width']); ?>" height="<?php echo esc_attr((string)$email_countdown_timer_frame_size['height']); ?>" style="border:0;max-width:100%" sandbox="allow-scripts" referrerpolicy="no-referrer"></iframe>
                        <?php echo Email_Countdown_Timer_Website::wrap( (string) ob_get_clean(), $email_countdown_timer_ui['saved'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped iframe and allowlisted formatted copy. ?>
                        <p id="ect-image-error" class="ect-error" role="alert" hidden><?php echo esc_html__('Countdown preview is unavailable. Reload or check rendering diagnostics.','tickloom-countdown-timers'); ?></p>
                        <p><strong><?php echo esc_html__('Ends:','tickloom-countdown-timers'); ?></strong> <?php echo esc_html(Email_Countdown_Timer_Admin::deadline_text($email_countdown_timer_ui['saved'])); ?></p>
                        <?php endif; ?>
                        </details>
                    <?php endif; ?>
                </section>
                <?php Email_Countdown_Timer_Admin_Suite::companions(); ?>
                <section class="ect-card" id="ect-embed" tabindex="-1"><h3><?php echo esc_html__( 'Embed Codes', 'tickloom-countdown-timers' ); ?></h3>
                    <?php if ( $email_countdown_timer_ui['saved'] ) : ?>
                        <?php
                        $email_countdown_timer_deadline = Email_Countdown_Timer_Admin::deadline_text( $email_countdown_timer_ui['saved'] );
                        $email_countdown_timer_image_url = add_query_arg( array( 'ecd_action' => 'render', 'ecd' => $email_countdown_timer_ui['original'], 'mode' => 'email' ), home_url( '/' ) );
                        $email_countdown_timer_evergreen = in_array( $email_countdown_timer_ui['saved']['schedule_mode'] ?? '', array( 'evergreen', 'shipping' ), true );
                        $email_countdown_timer_shortcode = '[' . Email_Countdown_Timer_Plugin::SHORTCODE . ' id="' . esc_attr( $email_countdown_timer_ui['original'] ) . '"]';
                        ?>
                        <section class="ect-disclosure" aria-labelledby="ect-website-title">
                            <h4 id="ect-website-title"><?php echo esc_html__( 'Website', 'tickloom-countdown-timers' ); ?></h4>
                            <p><?php echo esc_html__( 'In the block editor, add the Tickloom Countdown Timers block and select this timer. In other editors, paste the shortcode below. Website embeds refresh when the page becomes visible again.', 'tickloom-countdown-timers' ); ?></p>
                            <label for="ect-manual-shortcode"><?php echo esc_html__( 'Website Shortcode', 'tickloom-countdown-timers' ); ?></label><textarea id="ect-manual-shortcode" rows="2" readonly spellcheck="false"><?php echo esc_textarea( $email_countdown_timer_shortcode ); ?></textarea>
                            <button type="button" class="button" data-ect-copy="ect-manual-shortcode" hidden data-success="<?php echo esc_attr__( 'Copied to clipboard.', 'tickloom-countdown-timers' ); ?>" data-fallback="<?php echo esc_attr__( 'Copy was unavailable. The code is selected; use your keyboard or device copy command.', 'tickloom-countdown-timers' ); ?>"><?php echo esc_html__( 'Copy shortcode', 'tickloom-countdown-timers' ); ?></button><p id="ect-manual-shortcode-result" class="description"></p>
                        </section>
                        <?php if ( ! $email_countdown_timer_evergreen ) : ?>
                        <?php
                        $email_countdown_timer_email_html = '<img class="email-countdown-timer-image" loading="eager" data-no-lazy="1" referrerpolicy="no-referrer" src="' . esc_url( $email_countdown_timer_image_url ) . '" alt="' . esc_attr( Email_Countdown_Timer_Config::alt( $email_countdown_timer_ui['saved'], sprintf( /* translators: %s: absolute deadline and time zone. */ __( 'Countdown ends %s', 'tickloom-countdown-timers' ), $email_countdown_timer_deadline ) ) ) . '" style="display:block;max-width:100%;height:auto;border:0;">';
                        $email_countdown_timer_email_html = Email_Countdown_Timer_Embed::reserve( $email_countdown_timer_email_html, $email_countdown_timer_ui['saved'], true );
                        ?>
                        <section class="ect-disclosure" aria-labelledby="ect-iframe-title">
                            <h4 id="ect-iframe-title"><?php echo esc_html__('External website (iframe)','tickloom-countdown-timers'); ?></h4>
                            <p><?php echo esc_html__('Paste this HTML on another website. The countdown runs locally in the frame with the saved fonts, colors and labels. Iframes are for websites, not email. Your hosting must allow this frame to load on other sites.','tickloom-countdown-timers'); ?></p>
                            <?php $email_countdown_timer_frame_html = '<iframe src="'.esc_url(Email_Countdown_Timer_Frame::url($email_countdown_timer_ui['original'])).'" title="'.esc_attr__('Countdown timer','tickloom-countdown-timers').'" width="'.(int)$email_countdown_timer_frame_size['width'].'" height="'.(int)$email_countdown_timer_frame_size['height'].'" style="border:0;max-width:100%;" loading="lazy" sandbox="allow-scripts" referrerpolicy="no-referrer"></iframe>'; ?>
                            <label for="ect-manual-iframe"><?php echo esc_html__('Iframe HTML','tickloom-countdown-timers'); ?></label><textarea id="ect-manual-iframe" rows="5" readonly><?php echo esc_textarea($email_countdown_timer_frame_html); ?></textarea>
                            <button type="button" class="button" data-ect-copy="ect-manual-iframe" hidden data-success="<?php echo esc_attr__('Copied to clipboard.','tickloom-countdown-timers'); ?>" data-fallback="<?php echo esc_attr__('Select and copy manually.','tickloom-countdown-timers'); ?>"><?php echo esc_html__('Copy iframe HTML','tickloom-countdown-timers'); ?></button><p id="ect-manual-iframe-result" class="description"></p>
                        </section>
                        <section class="ect-disclosure" aria-labelledby="ect-email-title">
                            <h4 id="ect-email-title"><?php echo esc_html__( 'Email', 'tickloom-countdown-timers' ); ?></h4>
                            <p><?php echo esc_html__( 'Paste Email HTML into your mailing platform’s HTML editor, or use the Image URL in an image block. WordPress shortcodes do not work in email.', 'tickloom-countdown-timers' ); ?></p>
                            <label for="ect-manual-html"><?php echo esc_html__( 'Email HTML', 'tickloom-countdown-timers' ); ?></label><textarea id="ect-manual-html" rows="6" readonly><?php echo esc_textarea( $email_countdown_timer_email_html ); ?></textarea>
                            <button type="button" class="button" data-ect-copy="ect-manual-html" hidden data-success="<?php echo esc_attr__( 'Copied to clipboard.', 'tickloom-countdown-timers' ); ?>" data-fallback="<?php echo esc_attr__( 'Copy was unavailable. The code is selected; use your keyboard or device copy command.', 'tickloom-countdown-timers' ); ?>"><?php echo esc_html__( 'Copy Email HTML', 'tickloom-countdown-timers' ); ?></button><p id="ect-manual-html-result" class="description"></p>
                            <label for="ect-embed-code"><?php echo esc_html__( 'Image URL', 'tickloom-countdown-timers' ); ?></label><textarea id="ect-embed-code" rows="4" readonly spellcheck="false"><?php echo esc_textarea( $email_countdown_timer_image_url ); ?></textarea>
                            <button type="button" class="button" data-ect-copy="ect-embed-code" hidden data-success="<?php echo esc_attr__( 'Copied to clipboard.', 'tickloom-countdown-timers' ); ?>" data-fallback="<?php echo esc_attr__( 'Copy was unavailable. The code is selected; use your keyboard or device copy command.', 'tickloom-countdown-timers' ); ?>"><?php echo esc_html__( 'Copy image URL', 'tickloom-countdown-timers' ); ?></button><p id="ect-embed-code-result" class="description"></p>
                            <p class="description"><?php echo esc_html__( 'Email GIFs play for 60 seconds; an already downloaded image cannot refresh itself. Clients may cache, prefetch or block images. Always include the absolute deadline as visible text, and send a test email.', 'tickloom-countdown-timers' ); ?></p>
                        </section>
                        <?php endif; ?>
                    <?php else : ?><p><?php echo esc_html__( 'Embed codes are available after the first successful save.', 'tickloom-countdown-timers' ); ?></p><?php endif; ?>
                </section>
            </aside>
        </div>
        <dialog id="ect-delete-dialog" aria-labelledby="ect-dialog-title" aria-describedby="ect-dialog-description"><h2 id="ect-dialog-title"><?php echo esc_html__( 'Delete Timer?', 'tickloom-countdown-timers' ); ?></h2><p id="ect-dialog-description"><?php echo esc_html( sprintf( /* translators: %s: timer ID. */ __( 'Permanently delete %s? This cannot be undone and will break existing embeds.', 'tickloom-countdown-timers' ), Email_Countdown_Timer_Admin::display_name( $email_countdown_timer_ui['saved'] ?? array(), $email_countdown_timer_ui['original'], $email_countdown_timer_ui['name_collisions'] ) ) ); ?></p><div class="ect-inline"><button type="button" class="button" id="ect-delete-cancel" autofocus><?php echo esc_html__( 'Cancel', 'tickloom-countdown-timers' ); ?></button><button type="button" class="button ect-delete-button" id="ect-delete-confirm"><?php echo esc_html__( 'Delete permanently', 'tickloom-countdown-timers' ); ?></button></div></dialog>
    <?php endif; ?>
</div>
