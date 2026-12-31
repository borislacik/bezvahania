<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Google Calendar could not be updated. The message goes to the log, so it never contains the calendar ID or credentials.
 */
class CalendarSyncException extends RuntimeException {}
