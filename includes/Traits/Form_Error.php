<?php

namespace AILGC\Traits;

/**
 * Error handler trait.
 */
trait Form_Error {

	/**
	 * Holds the errors.
	 *
	 * @var array
	 */
	public $errors = [];

	/**
	 * Check if the form has an error.
	 *
	 * @param string $key Error key.
	 *
	 * @return boolean
	 */
	public function has_error( $key ) {
		return isset( $this->errors[ $key ] ) ? true : false;
	}

	/**
	 * Get an error by key.
	 *
	 * @param string $key Error key.
	 *
	 * @return string|false
	 */
	public function get_error( $key ) {
		if ( isset( $this->errors[ $key ] ) ) {
			return $this->errors[ $key ];
		}

		return false;
	}
}