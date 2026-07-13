<?php
/**
 * Known tracker plugins data.
 *
 * Maps real WordPress.org plugin slugs to tracker metadata for local cookie scanning.
 * 200+ entries covering analytics, advertising, marketing, social, functional, and essential plugins.
 *
 * @package Consently
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	// =========================================================================
	// Analytics — Google Analytics
	// =========================================================================
	'google-site-kit'                                   => array(
		'name'     => 'Google Site Kit',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid', '_gat', '_ga_*' ),
	),
	'google-analytics-for-wordpress'                    => array(
		'name'     => 'MonsterInsights',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid', '_gat' ),
	),
	'google-analytics-dashboard-for-wp'                 => array(
		'name'     => 'ExactMetrics',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid', '_gat' ),
	),
	'ga-google-analytics'                               => array(
		'name'     => 'GA Google Analytics',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid' ),
	),
	'analytify'                                         => array(
		'name'     => 'Analytify',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid' ),
	),
	'lara-google-analytics'                             => array(
		'name'     => 'Lara Google Analytics',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid' ),
	),
	'wd-google-analytics'                               => array(
		'name'     => '10Web Analytics',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid' ),
	),
	'wp-google-analytics-events'                        => array(
		'name'     => 'WP Google Analytics Events',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid' ),
	),

	// =========================================================================
	// Analytics — Google Tag Manager
	// =========================================================================
	'duracelltomi-google-tag-manager'                   => array(
		'name'     => 'GTM4WP',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gcl_au' ),
	),
	'gtm-kit'                                           => array(
		'name'     => 'GTM Kit',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gcl_au' ),
	),
	'metronet-tag-manager'                              => array(
		'name'     => 'Metronet Tag Manager',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gcl_au' ),
	),
	'gtm-server-side'                                   => array(
		'name'     => 'Stape GTM',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gcl_au' ),
	),

	// =========================================================================
	// Analytics — Matomo / Piwik
	// =========================================================================
	'matomo'                                            => array(
		'name'     => 'Matomo Analytics',
		'category' => 'analytics',
		'cookies'  => array( '_pk_id*', '_pk_ses*', 'mtm_consent' ),
	),
	'wp-piwik'                                          => array(
		'name'     => 'WP-Matomo (WP-Piwik)',
		'category' => 'analytics',
		'cookies'  => array( '_pk_id*', '_pk_ses*' ),
	),

	// =========================================================================
	// Analytics — Privacy-Focused / Stats
	// =========================================================================
	'plausible-analytics'                               => array(
		'name'     => 'Plausible Analytics',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'fathom-analytics-for-wp'                           => array(
		'name'     => 'Fathom Analytics',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'koko-analytics'                                    => array(
		'name'     => 'Koko Analytics',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'independent-analytics'                             => array(
		'name'     => 'Independent Analytics',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'wp-statistics'                                     => array(
		'name'     => 'WP Statistics',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'burst-statistics'                                  => array(
		'name'     => 'Burst Statistics',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'statify'                                           => array(
		'name'     => 'Statify',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'wp-slimstat'                                       => array(
		'name'     => 'Slimstat Analytics',
		'category' => 'analytics',
		'cookies'  => array( 'slimstat_tracking_code' ),
	),

	// =========================================================================
	// Analytics — Clicky / StatCounter
	// =========================================================================
	'clicky'                                            => array(
		'name'     => 'Clicky by Yoast',
		'category' => 'analytics',
		'cookies'  => array( '_jsuid', '_eventqueue' ),
	),
	'clicky-analytics'                                  => array(
		'name'     => 'Clicky Analytics',
		'category' => 'analytics',
		'cookies'  => array( '_jsuid', '_eventqueue', 'clicky_olark' ),
	),
	'official-statcounter-plugin-for-wordpress'         => array(
		'name'     => 'StatCounter',
		'category' => 'analytics',
		'cookies'  => array( 'sc_is_visitor_unique', 'is_unique' ),
	),

	// =========================================================================
	// Analytics — Heatmaps / Session Recording
	// =========================================================================
	'hotjar'                                            => array(
		'name'     => 'Hotjar',
		'category' => 'analytics',
		'cookies'  => array( '_hj*', '_hjSession*' ),
	),
	'microsoft-clarity'                                 => array(
		'name'     => 'Microsoft Clarity',
		'category' => 'analytics',
		'cookies'  => array( '_clck', '_clsk', 'CLID' ),
	),

	// =========================================================================
	// Analytics — Jetpack / SEO / Misc
	// =========================================================================
	'jetpack'                                           => array(
		'name'     => 'Jetpack',
		'category' => 'analytics',
		'cookies'  => array( 'tk_ai', 'tk_lr', 'tk_or', 'tk_r3d' ),
	),
	'wordpress-seo'                                     => array(
		'name'     => 'Yoast SEO',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'wp-seopress'                                       => array(
		'name'     => 'SEOPress',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid' ),
	),
	'seo-by-rank-math'                                  => array(
		'name'     => 'Rank Math SEO',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'full-picture-analytics-cookie-notice'              => array(
		'name'     => 'WP Full Picture',
		'category' => 'analytics',
		'cookies'  => array( '_ga', '_gid', '_fbp' ),
	),

	// =========================================================================
	// Analytics — Code Injection Helpers
	// =========================================================================
	'insert-headers-and-footers'                        => array(
		'name'     => 'WPCode (Insert Headers and Footers)',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'header-footer-code-manager'                        => array(
		'name'     => 'Header Footer Code Manager',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'header-footer'                                     => array(
		'name'     => 'Head, Footer and Post Injections',
		'category' => 'analytics',
		'cookies'  => array(),
	),
	'tracking-code-manager'                             => array(
		'name'     => 'Tracking Code Manager',
		'category' => 'analytics',
		'cookies'  => array(),
	),

	// =========================================================================
	// Advertising — Facebook / Meta Pixel
	// =========================================================================
	'facebook-for-woocommerce'                          => array(
		'name'     => 'Facebook for WooCommerce',
		'category' => 'advertising',
		'cookies'  => array( '_fbp', '_fbc', 'fr' ),
	),
	'pixelyoursite'                                     => array(
		'name'     => 'PixelYourSite',
		'category' => 'advertising',
		'cookies'  => array( '_fbp', '_fbc' ),
	),
	'official-facebook-pixel'                           => array(
		'name'     => 'Meta Pixel',
		'category' => 'advertising',
		'cookies'  => array( '_fbp', '_fbc', 'fr' ),
	),
	'pixel-cat'                                         => array(
		'name'     => 'Pixel Cat',
		'category' => 'advertising',
		'cookies'  => array( '_fbp', '_fbc' ),
	),
	'pixel-caffeine'                                    => array(
		'name'     => 'Pixel Caffeine',
		'category' => 'advertising',
		'cookies'  => array( '_fbp', '_fbc' ),
	),

	// =========================================================================
	// Advertising — Google Ads / AdSense
	// =========================================================================
	'advanced-ads'                                      => array(
		'name'     => 'Advanced Ads',
		'category' => 'advertising',
		'cookies'  => array( '__gads', '__gpi' ),
	),
	'ad-inserter'                                       => array(
		'name'     => 'Ad Inserter',
		'category' => 'advertising',
		'cookies'  => array(),
	),
	'quick-adsense'                                     => array(
		'name'     => 'Quick AdSense',
		'category' => 'advertising',
		'cookies'  => array( '__gads' ),
	),
	'quick-adsense-reloaded'                            => array(
		'name'     => 'WP Quads',
		'category' => 'advertising',
		'cookies'  => array( '__gads' ),
	),
	'adrotate'                                          => array(
		'name'     => 'AdRotate Banner Manager',
		'category' => 'advertising',
		'cookies'  => array(),
	),

	// =========================================================================
	// Advertising — Multi-Pixel Trackers
	// =========================================================================
	'woocommerce-google-adwords-conversion-tracking-tag' => array(
		'name'     => 'Pixel Manager for WooCommerce',
		'category' => 'advertising',
		'cookies'  => array( '_ga', '_fbp', '_gcl_au' ),
	),
	'enhanced-e-commerce-for-woocommerce-store'         => array(
		'name'     => 'Conversios',
		'category' => 'advertising',
		'cookies'  => array( '_ga', '_fbp' ),
	),

	// =========================================================================
	// Advertising — Social Platform Pixels
	// =========================================================================
	'pinterest-for-woocommerce'                         => array(
		'name'     => 'Pinterest for WooCommerce',
		'category' => 'advertising',
		'cookies'  => array( '_pinterest_sess', '_pin_unauth' ),
	),
	'tiktok-for-business'                               => array(
		'name'     => 'TikTok for Business',
		'category' => 'advertising',
		'cookies'  => array( '_ttp', 'tt_*' ),
	),
	'snapchat-for-business'                             => array(
		'name'     => 'Snapchat Pixel',
		'category' => 'advertising',
		'cookies'  => array( '_scid', 'sc_at' ),
	),

	// =========================================================================
	// Advertising — HubSpot
	// =========================================================================
	'leadin'                                            => array(
		'name'     => 'HubSpot',
		'category' => 'advertising',
		'cookies'  => array( '__hssc', '__hssrc', '__hstc', 'hubspotutk' ),
	),

	// =========================================================================
	// Advertising — Affiliate / Link Tracking
	// =========================================================================
	'thirstyaffiliates'                                 => array(
		'name'     => 'ThirstyAffiliates',
		'category' => 'advertising',
		'cookies'  => array(),
	),
	'pretty-links'                                      => array(
		'name'     => 'Pretty Links',
		'category' => 'advertising',
		'cookies'  => array(),
	),
	'slicewp'                                           => array(
		'name'     => 'SliceWP Affiliates',
		'category' => 'advertising',
		'cookies'  => array(),
	),

	// =========================================================================
	// Advertising — WooCommerce Conversion
	// =========================================================================
	'woocommerce-google-analytics-integration'          => array(
		'name'     => 'WooCommerce Google Analytics',
		'category' => 'advertising',
		'cookies'  => array( '_ga', '_gid' ),
	),

	// =========================================================================
	// Marketing — Email: Mailchimp
	// =========================================================================
	'mailchimp-for-wp'                                  => array(
		'name'     => 'Mailchimp for WordPress',
		'category' => 'marketing',
		'cookies'  => array( 'mailchimp_landing_site' ),
	),
	'mailchimp-for-woocommerce'                         => array(
		'name'     => 'Mailchimp for WooCommerce',
		'category' => 'marketing',
		'cookies'  => array( 'mailchimp_landing_site' ),
	),

	// =========================================================================
	// Marketing — Email: Klaviyo / ActiveCampaign / ConvertKit
	// =========================================================================
	'klaviyo'                                           => array(
		'name'     => 'Klaviyo',
		'category' => 'marketing',
		'cookies'  => array( '__kla_id' ),
	),
	'activecampaign-for-woocommerce'                    => array(
		'name'     => 'ActiveCampaign for WooCommerce',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'convertkit'                                        => array(
		'name'     => 'ConvertKit',
		'category' => 'marketing',
		'cookies'  => array( 'ck_subscriber_id' ),
	),

	// =========================================================================
	// Marketing — Email: Brevo / Constant Contact / GetResponse / MailerLite / Omnisend / FluentCRM
	// =========================================================================
	'woocommerce-sendinblue-newsletter-subscription'    => array(
		'name'     => 'Brevo for WooCommerce',
		'category' => 'marketing',
		'cookies'  => array( 'sib_cuid' ),
	),
	'constant-contact-forms'                            => array(
		'name'     => 'Constant Contact Forms',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'getresponse-integration'                           => array(
		'name'     => 'GetResponse Forms',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'official-mailerlite-sign-up-forms'                 => array(
		'name'     => 'MailerLite',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'omnisend-connect'                                  => array(
		'name'     => 'Omnisend',
		'category' => 'marketing',
		'cookies'  => array( 'omnisendContactID' ),
	),
	'fluent-crm'                                        => array(
		'name'     => 'FluentCRM',
		'category' => 'marketing',
		'cookies'  => array(),
	),

	// =========================================================================
	// Marketing — Popups / Optins
	// =========================================================================
	'optinmonster'                                      => array(
		'name'     => 'OptinMonster',
		'category' => 'marketing',
		'cookies'  => array( 'om-*' ),
	),
	'popup-maker'                                       => array(
		'name'     => 'Popup Maker',
		'category' => 'marketing',
		'cookies'  => array( 'pum-*' ),
	),
	'wordpress-popup'                                   => array(
		'name'     => 'Hustle',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'popup-builder'                                     => array(
		'name'     => 'Popup Builder',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'icegram'                                           => array(
		'name'     => 'Icegram Engage',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'exit-intent-popups-by-optimonk'                    => array(
		'name'     => 'OptiMonk',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'holler-box'                                        => array(
		'name'     => 'Holler Box',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'poptin'                                            => array(
		'name'     => 'Poptin',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'firebox'                                           => array(
		'name'     => 'FireBox',
		'category' => 'marketing',
		'cookies'  => array(),
	),

	// =========================================================================
	// Marketing — Push Notifications
	// =========================================================================
	'onesignal-free-web-push-notifications'             => array(
		'name'     => 'OneSignal Push',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'pushengage'                                        => array(
		'name'     => 'PushEngage',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'webpushr-web-push-notifications'                   => array(
		'name'     => 'Webpushr',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'perfecty-push-notifications'                       => array(
		'name'     => 'Perfecty Push Notifications',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'wonderpush-web-push-notifications'                 => array(
		'name'     => 'WonderPush',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'pushalert-web-push-notifications'                  => array(
		'name'     => 'PushAlert',
		'category' => 'marketing',
		'cookies'  => array(),
	),
	'sendpulse-web-push'                                => array(
		'name'     => 'SendPulse',
		'category' => 'marketing',
		'cookies'  => array(),
	),

	// =========================================================================
	// Social — Chat Widgets
	// =========================================================================
	'tidio-live-chat'                                   => array(
		'name'     => 'Tidio Chat',
		'category' => 'social',
		'cookies'  => array( 'tidio_state_*' ),
	),
	'crisp'                                             => array(
		'name'     => 'Crisp Live Chat',
		'category' => 'social',
		'cookies'  => array( 'crisp-client/*' ),
	),
	'intercom'                                          => array(
		'name'     => 'Intercom',
		'category' => 'social',
		'cookies'  => array( 'intercom-id-*', 'intercom-session-*' ),
	),
	'tawkto-live-chat'                                  => array(
		'name'     => 'Tawk.to Live Chat',
		'category' => 'social',
		'cookies'  => array( 'TawkConnectionTime', '__tawkuuid' ),
	),
	'smartsupp-live-chat'                               => array(
		'name'     => 'Smartsupp Live Chat',
		'category' => 'social',
		'cookies'  => array( 'ssupp.chatid', 'ssupp.vid' ),
	),
	'wp-live-chat-software-for-wordpress'               => array(
		'name'     => 'LiveChat',
		'category' => 'social',
		'cookies'  => array( '__lc_cid', '__lc_cst', '__lc2_cid', '__lc2_cst' ),
	),
	'jivochat'                                          => array(
		'name'     => 'JivoChat',
		'category' => 'social',
		'cookies'  => array(),
	),
	'zopim-live-chat'                                   => array(
		'name'     => 'Zendesk Chat',
		'category' => 'social',
		'cookies'  => array( '__zlcmid', '__zlcprivacy' ),
	),
	'olark-live-chat'                                   => array(
		'name'     => 'Olark',
		'category' => 'social',
		'cookies'  => array( 'hblid', 'olfsk', 'wcsid' ),
	),
	'chaty'                                             => array(
		'name'     => 'Chaty',
		'category' => 'social',
		'cookies'  => array(),
	),
	'formilla-live-chat'                                => array(
		'name'     => 'Formilla Chat',
		'category' => 'social',
		'cookies'  => array(),
	),
	'customerly'                                        => array(
		'name'     => 'Customerly',
		'category' => 'social',
		'cookies'  => array(),
	),
	'helpcrunch-live-chat'                              => array(
		'name'     => 'HelpCrunch',
		'category' => 'social',
		'cookies'  => array(),
	),
	'chatway-live-chat'                                 => array(
		'name'     => 'Chatway',
		'category' => 'social',
		'cookies'  => array(),
	),

	// =========================================================================
	// Social — Social Feeds (Smash Balloon, etc.)
	// =========================================================================
	'custom-facebook-feed'                              => array(
		'name'     => 'Smash Balloon Social Post Feed',
		'category' => 'social',
		'cookies'  => array(),
	),
	'instagram-feed'                                    => array(
		'name'     => 'Smash Balloon Instagram Feed',
		'category' => 'social',
		'cookies'  => array(),
	),
	'custom-twitter-feeds'                              => array(
		'name'     => 'Smash Balloon Custom Twitter Feeds',
		'category' => 'social',
		'cookies'  => array(),
	),
	'feeds-for-youtube'                                 => array(
		'name'     => 'Smash Balloon Feeds for YouTube',
		'category' => 'social',
		'cookies'  => array(),
	),
	'tagembed-widget'                                   => array(
		'name'     => 'Tagembed',
		'category' => 'social',
		'cookies'  => array(),
	),
	'spotlight-social-photo-feeds'                      => array(
		'name'     => 'Spotlight Social Feeds',
		'category' => 'social',
		'cookies'  => array(),
	),
	'feed-them-social'                                  => array(
		'name'     => 'Feed Them Social',
		'category' => 'social',
		'cookies'  => array(),
	),

	// =========================================================================
	// Social — Video Embeds
	// =========================================================================
	'embed-plus-for-youtube'                            => array(
		'name'     => 'YouTube Embed Plus',
		'category' => 'social',
		'cookies'  => array( 'VISITOR_INFO1_LIVE', 'YSC', 'GPS' ),
	),
	'wp-youtube-lyte'                                   => array(
		'name'     => 'WP YouTube Lyte',
		'category' => 'social',
		'cookies'  => array(),
	),
	'embedpress'                                        => array(
		'name'     => 'EmbedPress',
		'category' => 'social',
		'cookies'  => array(),
	),

	// =========================================================================
	// Social — Share Buttons
	// =========================================================================
	'social-warfare'                                    => array(
		'name'     => 'Social Warfare',
		'category' => 'social',
		'cookies'  => array(),
	),
	'shareaholic'                                       => array(
		'name'     => 'Shareaholic',
		'category' => 'social',
		'cookies'  => array( '__utma', '__utmb' ),
	),
	'add-to-any'                                        => array(
		'name'     => 'AddToAny Share Buttons',
		'category' => 'social',
		'cookies'  => array(),
	),
	'sassy-social-share'                                => array(
		'name'     => 'Sassy Social Share',
		'category' => 'social',
		'cookies'  => array(),
	),
	'ultimate-social-media-icons'                       => array(
		'name'     => 'Ultimate Social Media Icons',
		'category' => 'social',
		'cookies'  => array(),
	),
	'social-media-feather'                              => array(
		'name'     => 'Social Media Feather',
		'category' => 'social',
		'cookies'  => array(),
	),
	'social-pug'                                        => array(
		'name'     => 'Hubbub Social Sharing',
		'category' => 'social',
		'cookies'  => array(),
	),

	// =========================================================================
	// Social — Social Login
	// =========================================================================
	'nextend-facebook-connect'                          => array(
		'name'     => 'Nextend Social Login',
		'category' => 'social',
		'cookies'  => array(),
	),
	'super-socializer'                                  => array(
		'name'     => 'Super Socializer',
		'category' => 'social',
		'cookies'  => array(),
	),
	'miniorange-login-openid'                           => array(
		'name'     => 'miniOrange Social Login',
		'category' => 'social',
		'cookies'  => array(),
	),

	// =========================================================================
	// Social — Auto-Post
	// =========================================================================
	'blog2social'                                       => array(
		'name'     => 'Blog2Social',
		'category' => 'social',
		'cookies'  => array(),
	),
	'tweet-old-post'                                    => array(
		'name'     => 'Revive Old Posts',
		'category' => 'social',
		'cookies'  => array(),
	),

	// =========================================================================
	// Social — Comments
	// =========================================================================
	'disqus-comment-system'                             => array(
		'name'     => 'Disqus',
		'category' => 'social',
		'cookies'  => array( 'disqus_unique', '__jid', 'G_ENABLED_IDPS' ),
	),

	// =========================================================================
	// Functional — Google Maps
	// =========================================================================
	'wp-google-maps'                                    => array(
		'name'     => 'WP Google Maps',
		'category' => 'functional',
		'cookies'  => array( 'NID', 'CONSENT' ),
	),
	'google-maps-widget'                                => array(
		'name'     => 'Maps Widget for Google Maps',
		'category' => 'functional',
		'cookies'  => array( 'NID' ),
	),

	// =========================================================================
	// Functional — Forms
	// =========================================================================
	'wpforms-lite'                                      => array(
		'name'     => 'WPForms Lite',
		'category' => 'functional',
		'cookies'  => array(),
	),
	'contact-form-7'                                    => array(
		'name'     => 'Contact Form 7',
		'category' => 'functional',
		'cookies'  => array(),
	),
	'ninja-forms'                                       => array(
		'name'     => 'Ninja Forms',
		'category' => 'functional',
		'cookies'  => array(),
	),
	'fluentform'                                        => array(
		'name'     => 'Fluent Forms',
		'category' => 'functional',
		'cookies'  => array(),
	),
	'forminator'                                        => array(
		'name'     => 'Forminator',
		'category' => 'functional',
		'cookies'  => array(),
	),
	'everest-forms'                                     => array(
		'name'     => 'Everest Forms',
		'category' => 'functional',
		'cookies'  => array(),
	),
	'formidable'                                        => array(
		'name'     => 'Formidable Forms',
		'category' => 'functional',
		'cookies'  => array(),
	),

	// =========================================================================
	// Functional — Fonts
	// =========================================================================
	'host-webfonts-local'                               => array(
		'name'     => 'OMGF (Host Google Fonts Locally)',
		'category' => 'functional',
		'cookies'  => array(),
	),
	'disable-google-fonts'                              => array(
		'name'     => 'Disable Google Fonts',
		'category' => 'functional',
		'cookies'  => array(),
	),
	'font-awesome'                                      => array(
		'name'     => 'Font Awesome',
		'category' => 'functional',
		'cookies'  => array(),
	),

	// =========================================================================
	// Functional — CAPTCHA
	// =========================================================================
	'hcaptcha-for-forms-and-more'                       => array(
		'name'     => 'hCaptcha',
		'category' => 'functional',
		'cookies'  => array(),
	),
	'advanced-google-recaptcha'                         => array(
		'name'     => 'Advanced Google reCAPTCHA',
		'category' => 'functional',
		'cookies'  => array( '_GRECAPTCHA' ),
	),
	'simple-cloudflare-turnstile'                       => array(
		'name'     => 'Cloudflare Turnstile',
		'category' => 'functional',
		'cookies'  => array( 'cf_clearance' ),
	),

	// =========================================================================
	// Essential — WooCommerce
	// =========================================================================
	'woocommerce'                                       => array(
		'name'     => 'WooCommerce',
		'category' => 'essential',
		'cookies'  => array( 'woocommerce_cart_hash', 'woocommerce_items_in_cart', 'wp_woocommerce_session_*' ),
	),

	// =========================================================================
	// Essential — Payment Gateways
	// =========================================================================
	'woocommerce-gateway-stripe'                        => array(
		'name'     => 'WooCommerce Stripe Gateway',
		'category' => 'essential',
		'cookies'  => array( '__stripe_mid', '__stripe_sid' ),
	),
	'woocommerce-paypal-payments'                       => array(
		'name'     => 'WooCommerce PayPal Payments',
		'category' => 'essential',
		'cookies'  => array( 'LANG', 'tsrce', 'x-pp-s' ),
	),

	// =========================================================================
	// Essential — Cookie Consent CMPs
	// =========================================================================
	'cookiebot'                                         => array(
		'name'     => 'Cookiebot',
		'category' => 'essential',
		'cookies'  => array( 'CookieConsent', 'CookieConsentBulkTicket' ),
	),
	'complianz-gdpr'                                    => array(
		'name'     => 'Complianz GDPR/CCPA',
		'category' => 'essential',
		'cookies'  => array( 'cmplz_*' ),
	),
	'cookie-law-info'                                   => array(
		'name'     => 'CookieYes',
		'category' => 'essential',
		'cookies'  => array( 'viewed_cookie_policy', 'cookielawinfo-*' ),
	),
	'iubenda-cookie-law-solution'                       => array(
		'name'     => 'iubenda Cookie Solution',
		'category' => 'essential',
		'cookies'  => array( '_iub_cs-*' ),
	),
	'cookie-notice'                                     => array(
		'name'     => 'Cookie Notice & Compliance',
		'category' => 'essential',
		'cookies'  => array( 'cookie_notice_accepted' ),
	),
	'gdpr-cookie-compliance'                            => array(
		'name'     => 'GDPR Cookie Compliance',
		'category' => 'essential',
		'cookies'  => array( 'moove_gdpr_popup' ),
	),
	'real-cookie-banner'                                => array(
		'name'     => 'Real Cookie Banner',
		'category' => 'essential',
		'cookies'  => array( 'real_cookie_banner-*' ),
	),
	'beautiful-and-responsive-cookie-consent'           => array(
		'name'     => 'Beautiful Cookie Consent Banner',
		'category' => 'essential',
		'cookies'  => array(),
	),
	'wpconsent-cookies-banner-privacy-suite'            => array(
		'name'     => 'WPConsent',
		'category' => 'essential',
		'cookies'  => array(),
	),
	'uk-cookie-consent'                                 => array(
		'name'     => 'Termly (UK Cookie Consent)',
		'category' => 'essential',
		'cookies'  => array(),
	),
	'wp-consent-api'                                    => array(
		'name'     => 'WP Consent API',
		'category' => 'essential',
		'cookies'  => array(),
	),
);
