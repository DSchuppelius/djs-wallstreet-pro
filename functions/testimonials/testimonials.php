<?php
defined("ABSPATH") || exit;

function is_testimonial_grid() {
    return str_contains(djs_loaded_template(), "testimonial-grid");
}

function is_testimonial_carousel() {
    $template = djs_loaded_template();
    return str_contains($template, "testimonial-carousel") || str_contains($template, "home");
}

function get_testimonial_columns() {
    return is_testimonial_grid() ? 6 : 12;
}
?>