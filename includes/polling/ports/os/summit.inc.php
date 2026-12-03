<?php

/*
 * Summit firmware reports the active port as ifIndex 5 in ifTable, while
 * the matching ifXTable counters use ifIndex 1. Match the tables by name
 * before the standard port poller calculates rates and writes the RRD.
 */
$port_stats = \LibreNMS\OS\Summit::normalizePortStats($port_stats);
