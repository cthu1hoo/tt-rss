<?php
interface IHandler {
    /** @deprecated use annotations instead */
    function csrf_ignore(string $method): bool;
    function before(string $method): bool;
    function after(): bool;
}
