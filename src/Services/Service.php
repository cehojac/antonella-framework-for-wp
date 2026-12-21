<?php

namespace CH\Services;

defined('ABSPATH') or exit;

/**
 * Base class for the services layer (v2 architecture standard).
 *
 * Services hold business logic that does not belong in controllers:
 * orchestrating models, calling external APIs, building payloads.
 * Controllers should stay thin and delegate to services.
 *
 * A service is a plain class: instantiate it where needed or expose
 * static helpers for stateless operations. Constructor injection of
 * dependencies is encouraged — services are not resolved by the
 * framework, they are regular PHP objects.
 */
abstract class Service
{
}
