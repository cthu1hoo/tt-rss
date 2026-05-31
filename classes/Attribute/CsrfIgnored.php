<?php

/**
 * Marks a handler method as CSRF-exempt.
 *
 * Used by Router_Backend to skip CSRF validation for read-only or public methods.
 *
 * @example
 *   #[CsrfIgnored]
 *   public function index() { ... }
 *
 *   #[CsrfIgnored]
 *   public function getfiltertree() { ... }
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class CsrfIgnored {}
