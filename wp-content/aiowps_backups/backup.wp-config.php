<?php
// Begin AIOWPSEC Firewall
if (file_exists('/home/comerin/public_html/aios-bootstrap.php')) {
	include_once('/home/comerin/public_html/aios-bootstrap.php');
}
// End AIOWPSEC Firewall
define( 'WP_CACHE', true );
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */
 // Added by WP Rocket


// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', "comerin_wp717" );

/** Database username */
define( 'DB_USER', "comerin_wp717" );

/** Database password */
define( 'DB_PASSWORD', "p9@PS[559c" );

/** Database hostname */
define( 'DB_HOST', "localhost" );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'g|O;[dh? 6E:^cDdBf[@]9{QWW7aDnW1d8>};4fbs/S.pIiTG=HN@6!lvM(m`#=A' );
define( 'SECURE_AUTH_KEY',  '`R-2w q4^LH-Wc*Xx(h@EzP3;1#A`ez%|d}BQJP%wu9:9/?^JXYsmfRM)#/nq&?;' );
define( 'LOGGED_IN_KEY',    'jGZbqTLC.`fwz.Hq3A|2a{+5Q5!TwP<v:eMWUd^$ URLvV4+1aotot5P*T>s67i.' );
define( 'NONCE_KEY',        'C42zAZ;Xfe;JBGJ$=nY>tI3 @Bo3b5>DtJ=C/2`&gAcI(_y):pA4i-J?grtu$7-@' );
define( 'AUTH_SALT',        'p@fZsRN,Erw!I4SZP+zmYK:1h<Zq;7@mwSJ&0$=hSs.P1/Zb8bZxgR+gt{QV*/H,' );
define( 'SECURE_AUTH_SALT', 'R9Qy<_T-T27!_iBt]LTjV#}NC8G0[hWNI9.4w-&oX} QOkA62!zV2~}t@AA6,sy>' );
define( 'LOGGED_IN_SALT',   ',eiJ%E?AML4y=`hoWrn Xu+r_Sa}%(!+Xzi<e0t/jdsg}/iCH=``D-H=ZimcxlWg' );
define( 'NONCE_SALT',       '2|WJgs7eQZH$~t&NvubVeMiF2RRck?o})msn`3mN5]&!x!2_C:yVk.`Rx]I8d@;8' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'H1QTn_';


/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', false ); // Evita mostrar los errores en pantalla

// Suprimir solo warnings y notices
error_reporting(E_ERROR | E_PARSE | E_CORE_ERROR | E_CORE_WARNING | E_COMPILE_ERROR | E_COMPILE_WARNING | E_RECOVERABLE_ERROR);
ini_set('display_errors', 0);

/* Add any custom values between this line and the "stop editing" line. */



define( 'DUPLICATOR_AUTH_KEY', 'N>NcSh_XT^nn^nj5u|POk6`}]ju9DoAM-[`[h7QNqVjyV%}ul#h}ZHntkUp7.CjU' );
define( 'DISABLE_WP_CRON', true );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';