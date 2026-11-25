<?php
/**
 * Contract for classes registered in RouterRegistry.
 *
 * RouterRegistry builds a handler in two steps:
 *
 *   1. ReflectionClass::newInstanceWithoutConstructor(), so that the CSRF and the
 *      #[AuthRequired]/#[AdminRequired] checks run before any handler work happens,
 *   2. an explicit __construct($args) once the request is allowed.
 *
 * Implementations therefore must
 *   - declare a public __construct(array $args) (Handler does this),
 *   - not depend on PHP having called the constructor during object creation,
 *   - not do request handling work outside the constructor which assumes state set up there.
 */
interface IHandler {
    function before(string $method): bool;
}
