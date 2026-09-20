<?php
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

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'the_quill_db' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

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
define( 'AUTH_KEY',         'I$x?R$UsQ]Ki0ub+kMrXr;|WuOOiaxAf3a8##Y2f[<%h_nkUQ~h3[Vle3|<16=n9' );
define( 'SECURE_AUTH_KEY',  'I||n}.l#GzAr^Kf%xp<_*%3wHlCo:$7xps{zE|ITb*:g5y+LKp$])#1),>D4]kz5' );
define( 'LOGGED_IN_KEY',    'sAzP(Z_ML ]CObjcR[{vLUV~{&Y*r`.)ONSV{8_v6koLBDW#M:CwxE&7zpb@q64o' );
define( 'NONCE_KEY',        '4qENir !wauhTbV`8p!-^gS2C~qYw]<95q-<9boA)mZ ,WuZCH$OgmL|&J@ZL%!]' );
define( 'AUTH_SALT',        'ewksQ%B@-i*!+f1qT(#o>w<V.4++=_IpJK63$i*10mpzpqX&[u s8D-`r~KsTyBG' );
define( 'SECURE_AUTH_SALT', 'bil_~VmdO(cFQUkzPx%xUqA&Li[O)/S:B85hd5*mg9EhpNeSAnMHP 666z*(qc^N' );
define( 'LOGGED_IN_SALT',   'x`Mv5,~mOZ@@n^qYIy]VJ~V_CX&HnuvKMT$/sA*K,)3!Ca~}C|eRh0^0@mjNQ{]S' );
define( 'NONCE_SALT',       'N<f<?)]BOA*eS*e5a(/ s-awP65&bEiVQW;+.{FfaOx(gSr#HNO98 9ggGBAhl,v' );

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
$table_prefix = 'wp_';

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

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
