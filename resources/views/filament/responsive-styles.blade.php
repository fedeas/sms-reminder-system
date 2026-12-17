{{-- Screen-size tweaks layered on top of Filament's own responsive layout. Breakpoints match Filament's (sm 640, lg 1024, xl 1280). --}}
<style>
    html {
        -webkit-text-size-adjust: 100%;
        text-size-adjust: 100%;
    }

    body {
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    /* Phones (< 640px) */
    @media (max-width: 639.98px) {
        .fi-main {
            padding-inline: 0.75rem;
        }

        .fi-header-heading {
            font-size: 1.375rem;
            line-height: 1.875rem;
        }

        /* Header buttons stack full width so they are easy to tap */
        .fi-header-actions-ctn {
            width: 100%;
        }

        .fi-header-actions-ctn .fi-btn {
            flex: 1 1 100%;
            justify-content: center;
            min-height: 2.75rem;
        }

        .fi-ta-cell,
        .fi-ta-header-cell {
            padding-inline: 0.5rem;
        }

        .fi-wi-stats-overview-stat-value {
            font-size: 1.5rem;
            line-height: 2rem;
        }

        /* iPhone Safari zooms into inputs smaller than 16px when focused */
        input,
        select,
        textarea {
            font-size: 16px !important;
        }
    }

    /* Small phones (< 400px), e.g. iPhone SE, compact Androids */
    @media (max-width: 399.98px) {
        .fi-main {
            padding-inline: 0.5rem;
        }

        .fi-ta-cell,
        .fi-ta-header-cell {
            padding-inline: 0.375rem;
        }

        .fi-ta-cell .fi-badge {
            font-size: 0.6875rem;
            padding-inline: 0.25rem;
        }
    }

    /* Tablets and small windows (640px – 1023px) */
    @media (min-width: 640px) and (max-width: 1023.98px) {
        .fi-main {
            padding-inline: 1.25rem;
        }

        .fi-header-heading {
            font-size: 1.75rem;
            line-height: 2.25rem;
        }
    }

    /* Small laptops, e.g. 13" MacBook (1024px – 1279px) */
    @media (min-width: 1024px) and (max-width: 1279.98px) {
        .fi-ta-cell,
        .fi-ta-header-cell {
            padding-inline: 0.625rem;
        }
    }

    /* Large monitors (≥ 1920px): slightly bigger text so it stays readable */
    @media (min-width: 1920px) {
        html {
            font-size: 17px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        *,
        *::before,
        *::after {
            animation-duration: 0.01ms !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>
