<?php
interface IHandler {
    function before(string $method): bool;
}
