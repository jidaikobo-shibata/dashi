<?php
namespace Dashi\Core;

use Dashi\Core\Posttype\Csv;
use Dashi\Core\Posttype\Search;

if (!defined('ABSPATH')) exit;

class Option
{
	public const ALTERNATE_CRON = 'dashi_alternate_wp_cron';
	private const CSV_DASHBOARD = 'dashi_show_csv_export_dashboard';

	private static function getSettingPageAllowedHtml()
	{
		return array(
			'div' => array('class' => true, 'id' => true, 'style' => true),
			'br' => array(),
			'h1' => array(),
			'h2' => array(),
			'form' => array('action' => true, 'method' => true),
			'fieldset' => array('style' => true),
			'legend' => array(),
			'label' => array('for' => true),
			'input' => array(
				'type' => true,
				'name' => true,
				'value' => true,
				'id' => true,
				'size' => true,
				'class' => true,
				'checked' => true,
			),
			'textarea' => array(
				'name' => true,
				'id' => true,
				'style' => true,
			),
			'p' => array(),
			'span' => array('title' => true),
			'a' => array(
				'href' => true,
				'title' => true,
				'class' => true,
			),
			'code' => array(),
		);
	}

	private static $opts = array(
		self::CSV_DASHBOARD => 'show csv export at dashboard.',
		'dashi_activate_pagepart' => 'Activate page part',
		ProtectedPages::SEARCH => 'Exclude password-protected posts, pages, and custom posts and their descendants from site search',
		ProtectedPages::ROBOTS => 'Add noindex and nofollow to password-protected posts, pages, and custom posts and their descendants',
		'dashi_enrich_search_result_page' => 'Enrich search result page',
		'dashi_ignore_checked_ontop' => 'Keep taxonomies\' order at edit page',
		'dashi_remove_host_at_upload_file' => 'Attempt to use root relative path when upload files',
		Security::HIDE_AUTHOR_ARCHIVES => 'Disable author archives and the WordPress author sitemap',
		Security::RESTRICT_REST_USERS => 'Require login to read users through the WordPress REST API',
		'dashi_google_map_api_key' => 'Get API-key from <a href="https://console.developers.google.com/apis/library">Google API library</a>.<br />1. Choose Project<br />2. Click +<br />3. Input name to create Project<br />4. Click Auth in sidebar and click create<br />5. Input name<br />6. create auth information and choose API-key<br />7. Go Library and choose "Google Maps JavaScript API", "Google Maps Embed API" and "Google Maps Geocoding API" and activate it.',
		'dashi_do_environmental_check' => 'Use dashboard environmental check.',
		'dashi_show_wp_version' => 'Show always WordPress version at admin-bar.',
		'dashi_do_eliminate_control_codes' => 'eliminate control codes when saving post.',
		'dashi_avoid_wp_redirect_admin_locations' => 'avoid wp redirect admin location.',
		'dashi_sitemap_depth_of_page' => 'set depth of page od [dashi_sitemap] (0 to ignore page)',
		'dashi_public_form_done_sendmail' => 'Send a mail when public form used.',
		'dashi_another_done_sendmail' => 'Send a mail when Another content updated.',
		'dashi_keep_ssl_connection' => 'Require HTTPS for frontend pages and public forms.',
		'dashi_do_eliminate_utf_separation' => 'eliminate utf separation when saving post.',

		'dashi_no_need_analytics' => 'No need to check Google Analytics (error suppress)',
		'dashi_no_need_security_plugin' => 'No need to check Security Plugin (error suppress)',

		'dashi_allow_comments' => 'Comments allowed site.',
		'dashi_allow_xmlrpc' => 'Use xmlrpc.php',
		'dashi_sitemap_page_upsidedown' => 'At Dashi Sitemap, turn page appears.',
		'dashi_development_mode' => 'Show error messages for developers',
		'dashi_sitemap_home_string' => 'At Dashi Sitemap, use this strings as a label.',
		'dashi_do_not_heavy_dashboard_check' => 'avoid heavy dashboard check (turn on at production).',
		'dashi_backup_is_ok' => 'When backup is available, check this.',
		'dashi_server_accesslog_is_ok' => 'When Server Access Log is available, check this.',
		'dashi_head_html_is_ok' => 'After check html, check this.',
		'dashi_utility_pages_are_ok' => 'After check utility pages, check this.',

		'dashi_alert_acl' => 'Confirmed the existence and validity of login-required content for content managed by WordPress.',
		'dashi_alert_fileacl' => 'Confirmed the existence and validity of login-required File (direct access).',

		'dashi_auto_update_core' => 'Auto Update (Core Major Version)',
		'dashi_auto_update_theme' => 'Auto Update (Theme)',
		'dashi_auto_update_plugin' => 'Auto Update (Plugin)',
		'dashi_auto_update_language' => 'Auto Update (Language)',
		self::ALTERNATE_CRON => 'Use WordPress alternate cron spawning',

		'dashi_specify_search_index' => 'Specify search index page, when url is not come up to search result. Input URL for each line.',
	);

	/*
	 * get options
	 * @return array
	 */
	public static function getOptions()
	{
		return static::$opts;
	}

	/*
	 * dbio
	 */
	private static function dbio()
	{
		if (Input::post('dashi_csv_options_submit')) {
			self::saveCsvSettings();
			return;
		}

		if (Input::post('dashi_options_submit'))
		{
			if (!current_user_can('manage_options')) return;

			$nonce = Input::post('_dashi_options_nonce');
			if (!is_string($nonce) || !wp_verify_nonce($nonce, 'dashi_save_options')) return;

			$posts = Input::post();
			$text_options = [
				'dashi_sitemap_depth_of_page',
				'dashi_google_map_api_key',
				'dashi_sitemap_home_string',
				'dashi_specify_search_index',
			];
			$settings = array_diff(array_keys(static::$opts), [self::CSV_DASHBOARD]);
			foreach ($settings as $key) {
				if (isset($posts[$key]) && !is_string($posts[$key])) return;
			}

			$trustedDomains = NotationDomainValidator::TRUSTED_RECIPIENT_DOMAINS;
			if (isset($posts[$trustedDomains])) {
				if (!is_string($posts[$trustedDomains])) return;
				update_option($trustedDomains, implode("\n", NotationDomainValidator::parseTrustedRecipientDomains($posts[$trustedDomains])));
			}

			foreach ($settings as $key) {
				if ($key === Security::RESTRICT_REST_USERS || in_array($key, ProtectedPages::OPTIONS, true)) {
					if (isset($posts[$key]) && in_array($posts[$key], ['0', '1'], true)) {
						update_option($key, (int) $posts[$key]);
					}
					continue;
				}
				if (!isset($posts[$key])) {
					delete_option($key);
					continue;
				}

				// 保存中も、有効なHTTPS等の設定を一時的に無効化しない。
				$value = in_array($key, $text_options, true) ? esc_html($posts[$key]) : 1;
				update_option($key, $value);
			}
		}
	}

	private static function saveCsvSettings()
	{
		if (!current_user_can('manage_options')) return;
		$nonce = Input::post('_dashi_csv_options_nonce');
		if (!is_string($nonce) || !wp_verify_nonce($nonce, 'dashi_save_csv_options')) return;

		update_option(Csv::POST_TYPES_OPTION, Csv::filterPostTypeSelection(Input::post(Csv::POST_TYPES_OPTION) ?? []));
		if (Input::post(self::CSV_DASHBOARD) === '1') {
			update_option(self::CSV_DASHBOARD, 1);
		} else {
			delete_option(self::CSV_DASHBOARD);
		}
	}

	private static function csvPostTypeSettings()
	{
		$selected = Csv::filterPostTypeSelection(get_option(Csv::POST_TYPES_OPTION, array()));
		$html = '<fieldset><legend>'
			. esc_html__('Post types allowed for CSV export', 'dashi') . '</legend>';
		$html .= '<p>' . esc_html__(
			'Select the post types you want to export from the dashboard. If none are selected, CSV export is unavailable.',
			'dashi'
		) . '</p>';
		foreach (Csv::getConfigurablePostTypes() as $post_type) {
			$html .= '<p><label><input type="checkbox" name="' . esc_attr(Csv::POST_TYPES_OPTION)
				. '[]" value="' . esc_attr($post_type->name) . '"'
				. checked(in_array($post_type->name, $selected, true), true, false)
				. ' /> ' . esc_html($post_type->label) . ' <code>' . esc_html($post_type->name)
				. '</code></label></p>';
		}
		return $html . '</fieldset>';
	}

	/*
	 * setting
	 */
	public static function setting()
	{
		static::dbio();

		// html
		$html = '';
		$html.= '<div class="wrap">';
		$html.= '<div id="icon-themes" class="icon32"><br /></div>';
		$html.= '<h1>' . esc_html__('Dashi Framework', 'dashi') . ' ' . esc_html__('Settings', 'dashi') . '</h1>';
		$html.= '<div class="postbox" style="margin-top: 15px;">';
		$html.= '<div class="inside">';
		$html.= '<h2>'.__("Settings", 'dashi').'</h2>';

		$html.= '<form action="" method="POST">';
		$html.= wp_nonce_field('dashi_save_options', '_dashi_options_nonce', true, false);
		$html.= '<input type="hidden" name="dashi_options_submit" value="1" />';

		foreach (static::$opts as $k => $v)
		{
			if (in_array($k, array(
				self::CSV_DASHBOARD,
				'dashi_sitemap_home_string',
				'dashi_sitemap_depth_of_page',
				'dashi_google_map_api_key',
				'dashi_specify_search_index'
			))) continue;
			if (substr($k, 0, 17) == 'dashi_auto_update') continue;
			$opt = $k === Security::RESTRICT_REST_USERS ? Security::restUsersRestricted() : get_option($k, in_array($k, ProtectedPages::OPTIONS, true));
			if ($k === Security::RESTRICT_REST_USERS || in_array($k, ProtectedPages::OPTIONS, true)) {
				// チェックを外した場合も、未設定と区別できる値を送る。
				$html .= '<input type="hidden" name="' . esc_attr($k) . '" value="0" />';
			}
			$checked = $opt ? ' checked="checked"' : '';
			$id = $k === self::ALTERNATE_CRON ? ' id="' . esc_attr(self::ALTERNATE_CRON) . '"' : '';
				// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
				$html.= '<p><label><input type="checkbox" name="'.$k.'" value="1"'.$checked.$id.' />'.__($v, 'dashi').'</label></p>';
			if ($k === self::ALTERNATE_CRON) {
				$html .= '<p>' . esc_html__(
					'Use this when WordPress cannot reach its own cron URL. A page request must reach WordPress. Constants set in wp-config.php take precedence.',
					'dashi'
				) . '</p>';
			}
		}

		// Google Map
		$k = 'dashi_google_map_api_key';
		$html.= '<fieldset style="border: 1px #aaa solid;padding: 10px 15px 0;margin:0 0 10px;"><legend><label for="'.$k.'">Google Map API Key</label></legend>';
		$html.= '<input type="text" name="'.$k.'" id="'.$k.'" size="40" value="'.get_option($k).'" />';
			// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			$html.= '<p>'.__(static::$opts[$k], 'dashi').'</p></fieldset>';

		// sitemap depth
		$k = 'dashi_sitemap_depth_of_page';
			// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			$html.= '<fieldset style="border: 1px #aaa solid;padding: 10px 15px 10px;"><legend><label for="'.$k.'">'.__(static::$opts[$k], 'dashi').'</label></legend>';
		$html.= '<input type="text" name="'.$k.'" id="'.$k.'" size="5" value="'.get_option($k).'" />';
		$html.= '</fieldset>';

		// sitemap depth
		$k = 'dashi_sitemap_home_string';
			// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			$html.= '<fieldset style="border: 1px #aaa solid;padding: 10px 15px 10px;"><legend><label for="'.$k.'">'.__(static::$opts[$k], 'dashi').'</label></legend>';
		$value = get_option($k) ?: __('Home', 'dashi');
		$html.= '<input type="text" name="'.$k.'" id="'.$k.'" size="20" value="'.$value.'" />';
		$html.= '</fieldset>';

		// updates
		$updates = array(
			'dashi_auto_update_core',
			'dashi_auto_update_theme',
			'dashi_auto_update_plugin',
			'dashi_auto_update_language'
		);
		$html.= '<fieldset style="border: 1px #aaa solid;padding: 10px 15px 10px;"><legend><label for="'.$k.'">'.__('Auto Update', 'dashi').'</label></legend>';
		// auto update
		foreach ($updates as $update)
		{
			$checked = get_option($update) ? ' checked="checked"' : '';
				// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
				$html.= '<p><label><input type="checkbox" name="'.$update.'" id="'.$update.'" size="20" value="1"'.$checked.' />'.__(static::$opts[$update], 'dashi').'</label></p>';
		}
		$html.= '</fieldset>';

		// specify search index url
		$k = 'dashi_specify_search_index';
			// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			$html.= '<fieldset style="border: 1px #aaa solid;padding: 10px 15px 10px;"><legend><label for="'.$k.'">'.__(static::$opts[$k], 'dashi').'</label></legend>';
		$html.= '<textarea style="width: 100%;min-height:6em" name="'.$k.'" id="'.$k.'">'.get_option($k).'</textarea>';
		$html.= '</fieldset>';

		$trustedDomains = NotationDomainValidator::TRUSTED_RECIPIENT_DOMAINS;
		$html .= '<fieldset style="border: 1px #aaa solid;padding: 10px 15px 10px;"><legend><label for="'
			. esc_attr($trustedDomains) . '">'
			. esc_html__('Trusted recipient domains for Contact Form 7', 'dashi') . '</label></legend>';
		$html .= '<p>' . esc_html__('Enter one domain per line. Only exact domains match. Invalid entries are ignored.', 'dashi') . '</p>';
		$html .= '<textarea style="width: 100%;min-height:6em" name="' . esc_attr($trustedDomains)
			. '" id="' . esc_attr($trustedDomains) . '">'
			. esc_textarea(implode("\n", NotationDomainValidator::trustedRecipientDomains())) . '</textarea></fieldset>';

		$html.= '<p><input type="submit" value="'.__('Submit', 'dashi').'" class="button button-primary button-large" /></p>';
		$html.= '</form>';
		$html.= '</div><!--/.inside-->';
		$html.= '</div><!--/.postbox-->';
		$html.= '</div><!--/.wrap-->';

		echo wp_kses($html, static::getSettingPageAllowedHtml());
		echo '<div class="wrap"><section class="postbox" id="dashi-manual-crawl"><div class="inside">';
		echo '<h2>' . esc_html__('Search crawl', 'dashi') . '</h2>';
		Search::manualCrawlResult();
		Search::crawlNotice();
		Search::manualCrawlForm();
		echo '</div></section></div>';

		$html = '<div class="wrap"><div class="postbox" id="dashi-csv-export"><div class="inside">';
		$html .= '<h2>' . esc_html__('CSV export', 'dashi') . '</h2>';
		$html .= '<form action="#dashi-csv-export" method="post">';
		$html .= wp_nonce_field('dashi_save_csv_options', '_dashi_csv_options_nonce', true, false);
		$html .= '<input type="hidden" name="dashi_csv_options_submit" value="1" />';
		$html .= '<p><label><input type="checkbox" name="' . esc_attr(self::CSV_DASHBOARD) . '" value="1"'
			. checked((bool) get_option(self::CSV_DASHBOARD), true, false) . ' /> '
			. esc_html__('show csv export at dashboard.', 'dashi') . '</label></p>';
		$html .= self::csvPostTypeSettings();
		$html .= '<p><input type="submit" value="' . esc_attr__('Save CSV export settings', 'dashi')
			. '" class="button button-primary" /></p></form></div></div></div>';
		echo wp_kses($html, static::getSettingPageAllowedHtml());

		$html = '<div class="wrap">';
		$html.= '<div id="icon-themes" class="icon32"><br /></div>';
		$html.= '<div class="postbox" style="margin-top: 15px;">';
		$html.= '<div class="inside" id="help_area">';
		$html.= '<h2>'.__("Help", 'dashi').'</h2>';
		$html.= '<div><a href="?page=dashi_options&amp;help=posttype#help_area">Post Type</a> | ';
		$html.= '<a href="?page=dashi_options&amp;help=shortcode#help_area">shortcode</a> | ';
		$html.= '<a href="?page=dashi_options&amp;help=hooks#help_area">Hooks</a> | ';
		$html.= '</div>';

			$html.= '<div class="inside">';
			echo wp_kses($html, static::getSettingPageAllowedHtml());
?>
<textarea style="width: 100%;height: 500px;border: 1px #aaa solid;padding: 10px;font-family: monospace;">
<?php
if (input::get('help') == 'form')
{
	Form\Option::help();
}
elseif (input::get('help') == 'form_re')
{
	Form\Option::help_re();
}
elseif (input::get('help') == 'form_to')
{
	Form\Option::help_to();
}
elseif (input::get('help') == 'shortcode')
{
	Shortcode::option();
}
elseif (input::get('help') == 'hooks')
{
	Posttype\Option::helpHooks();
}
else
{
	Posttype\Option::help();
}
?>
</textarea>

<?php
		$html = '</div><!--/.inside-->';
		$html.= '</div><!--/.postbox-->';
		$html.= '</div><!--/.wrap-->';

			echo wp_kses($html, static::getSettingPageAllowedHtml());
		}
	}
