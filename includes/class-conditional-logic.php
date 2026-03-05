<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Conditional_Logic {
	public static function should_show( array $field, array $values = array(), int $quantity = 1, array $context = array() ): bool {
		$depends_on = $field['condition_field'] ?? '';
		$condition  = $field['condition_value'] ?? '';
		$operator   = $field['condition_operator'] ?? 'equals';
		$min_qty    = isset( $field['min_qty'] ) ? (int) $field['min_qty'] : 0;

		if ( $min_qty > 0 && $quantity < $min_qty ) {
			return false;
		}

		if ( isset( $field['min_subtotal'] ) && (float) $field['min_subtotal'] > 0 ) {
			$subtotal = (float) ( $context['cart_subtotal'] ?? 0 );
			if ( $subtotal < (float) $field['min_subtotal'] ) {
				return false;
			}
		}

		if ( ! self::match_csv_condition( (string) ( $field['user_roles'] ?? '' ), (string) ( $context['user_role'] ?? '' ) ) ) {
			return false;
		}

		if ( ! self::match_csv_condition( (string) ( $field['variation_ids'] ?? '' ), (string) ( $context['variation_id'] ?? '' ) ) ) {
			return false;
		}

		$categories = isset( $context['product_categories'] ) && is_array( $context['product_categories'] ) ? $context['product_categories'] : array();
		if ( ! self::match_any_csv_condition( (string) ( $field['categories'] ?? '' ), $categories ) ) {
			return false;
		}

		if ( ! empty( $depends_on ) && '' !== $condition ) {
			$current = $values[ $depends_on ] ?? '';
			switch ( $operator ) {
				case 'not_equals':
					if ( (string) $current === (string) $condition ) {
						return false;
					}
					break;
				case 'contains':
					if ( false === stripos( (string) $current, (string) $condition ) ) {
						return false;
					}
					break;
				default:
					if ( (string) $current !== (string) $condition ) {
						return false;
					}
					break;
			}
		}

		$custom_rule = (string) ( $field['custom_rule'] ?? '' );
		if ( '' !== trim( $custom_rule ) && ! self::evaluate_custom_rule( $custom_rule, $values, $quantity, $context ) ) {
			return false;
		}

		return true;
	}

	private static function match_csv_condition( string $csv_values, string $current ): bool {
		$list = self::csv_to_list( $csv_values );
		if ( empty( $list ) ) {
			return true;
		}
		return in_array( strtolower( $current ), $list, true );
	}

	private static function match_any_csv_condition( string $csv_values, array $current_values ): bool {
		$list = self::csv_to_list( $csv_values );
		if ( empty( $list ) ) {
			return true;
		}

		$normalized = array_map( 'strtolower', array_map( 'strval', $current_values ) );
		return count( array_intersect( $list, $normalized ) ) > 0;
	}

	private static function csv_to_list( string $csv_values ): array {
		if ( '' === trim( $csv_values ) ) {
			return array();
		}
		$parts = array_map( 'trim', explode( ',', strtolower( $csv_values ) ) );
		return array_values( array_filter( $parts, static fn( $v ) => '' !== $v ) );
	}

	private static function evaluate_custom_rule( string $rule, array $values, int $quantity, array $context ): bool {
		$tokens = preg_split( '/\s*&&\s*/', trim( $rule ) );
		if ( ! is_array( $tokens ) ) {
			return true;
		}

		foreach ( $tokens as $token ) {
			$token = trim( (string) $token );
			if ( '' === $token ) {
				continue;
			}
			if ( ! self::evaluate_rule_token( $token, $values, $quantity, $context ) ) {
				return false;
			}
		}

		return true;
	}

	private static function evaluate_rule_token( string $token, array $values, int $quantity, array $context ): bool {
		$subtotal   = (float) ( $context['cart_subtotal'] ?? 0 );
		$user_role  = strtolower( (string) ( $context['user_role'] ?? '' ) );
		$variation  = (string) ( $context['variation_id'] ?? '' );
		$categories = array_map( 'strtolower', (array) ( $context['product_categories'] ?? array() ) );

		if ( preg_match( '/^qty\s*(>=|<=|>|<|=)\s*(\d+)$/i', $token, $m ) ) {
			return self::compare_numeric( (float) $quantity, $m[1], (float) $m[2] );
		}

		if ( preg_match( '/^subtotal\s*(>=|<=|>|<|=)\s*(\d+(?:\.\d+)?)$/i', $token, $m ) ) {
			return self::compare_numeric( $subtotal, $m[1], (float) $m[2] );
		}

		if ( preg_match( '/^role:(.+)$/i', $token, $m ) ) {
			return $user_role === strtolower( trim( $m[1] ) );
		}

		if ( preg_match( '/^variation:(\d+)$/i', $token, $m ) ) {
			return $variation === $m[1];
		}

		if ( preg_match( '/^category:(.+)$/i', $token, $m ) ) {
			return in_array( strtolower( trim( $m[1] ) ), $categories, true );
		}

		if ( preg_match( '/^field:([a-zA-Z0-9_\-]+)\s*(=|!=|~)\s*(.+)$/', $token, $m ) ) {
			$current = (string) ( $values[ $m[1] ] ?? '' );
			$expect  = trim( $m[3] );
			if ( '=' === $m[2] ) {
				return $current === $expect;
			}
			if ( '!=' === $m[2] ) {
				return $current !== $expect;
			}
			return false !== stripos( $current, $expect );
		}

		return true;
	}

	private static function compare_numeric( float $left, string $operator, float $right ): bool {
		switch ( $operator ) {
			case '>':
				return $left > $right;
			case '<':
				return $left < $right;
			case '>=':
				return $left >= $right;
			case '<=':
				return $left <= $right;
			default:
				return $left === $right;
		}
	}
}
