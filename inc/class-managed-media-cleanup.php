<?php
/**
 * Containment for destructive cleanup of managed media.
 *
 * @package VideoWhisperVideoShareVOD
 */

namespace VideoWhisper\VideoShareVOD;

defined( 'ABSPATH' ) || exit;

final class Managed_Media_Cleanup {
	/**
	 * Resolve a local child beneath the configured root, with no symlinked
	 * children or ambiguous relative components.
	 */
	public static function resolve( $path, $root, $directory = false ) {
		if ( ! is_string( $path ) || ! is_string( $root ) || '' === $path || '' === $root ||
			str_contains( $path, "\0" ) || str_contains( $root, "\0" ) ||
			wp_is_stream( $path ) || wp_is_stream( $root ) ) {
			return '';
		}

		$root = untrailingslashit( wp_normalize_path( $root ) );
		$path = untrailingslashit( wp_normalize_path( $path ) );
		if ( ! preg_match( '#\A(?:/|[A-Za-z]:/)#', $root ) || ! str_starts_with( $path, $root . '/' ) ) {
			return '';
		}

		$relative = substr( $path, strlen( $root ) + 1 );
		if ( '' === $relative || array_intersect( explode( '/', $relative ), array( '', '.', '..' ) ) ) {
			return '';
		}

		$real_root = realpath( $root );
		$real_path = realpath( $path );
		if ( false === $real_root || false === $real_path || ! is_dir( $real_root ) || is_link( $path ) ) {
			return '';
		}

		$expected = untrailingslashit( wp_normalize_path( $real_root ) ) . '/' . $relative;
		if ( wp_normalize_path( $real_path ) !== $expected || ! ( $directory ? is_dir( $real_path ) : is_file( $real_path ) ) ) {
			return '';
		}

		return $expected;
	}

	/** Delete only the exact regular file under the configured media root. */
	public static function delete( $path, $root ) {
		$file = self::resolve( $path, $root );
		return '' !== $file && wp_delete_file_from_directory( $file, $root );
	}
}
