<?php
interface IHandler {
    function before(string $method): bool;
    function after(): bool;
}
