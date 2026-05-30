<?php

/**
 * Marks a handler method as CSRF-exempt.
 *
 * Used by Router_Backend to skip CSRF validation for read-only or public methods.
 * Replaces the legacy csrf_ignore() method pattern on IHandler implementations.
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
