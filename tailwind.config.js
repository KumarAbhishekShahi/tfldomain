/** Shared Tailwind theme + content globs (single source of truth). */
module.exports = {
  "darkMode": "class",
  "content": [
    "./*.html",
    "./*/index.html",
    "./*/*/index.html",
    "./assets/js/*.js",
    "./cms/*.php",
    "./cms/templates/*.html",
    "./admin/*.js"
  ],
  "theme": {
    "extend": {
      "colors": {
        "on-error-container": "#93000a",
        "tertiary-fixed": "#e3dfff",
        "surface-tint": "#2855cb",
        "outline": "#747685",
        "secondary-fixed-dim": "#ffb86e",
        "tertiary-fixed-dim": "#c4c0ff",
        "border-divider": "#F2F2F2",
        "outline-variant": "#c4c5d6",
        "on-secondary-fixed": "#2c1600",
        "on-error": "#ffffff",
        "surface-bright": "#f9f9ff",
        "surface": "#f9f9ff",
        "inverse-primary": "#b5c4ff",
        "surface-container-high": "#e4e8f4",
        "text-heading": "#1D1A4E",
        "on-secondary": "#ffffff",
        "surface-container": "#e9eefa",
        "on-background": "#171c24",
        "on-tertiary-container": "#ccc9ff",
        "on-primary": "#ffffff",
        "error": "#ba1a1a",
        "on-tertiary": "#ffffff",
        "primary-container": "#1e4ec4",
        "surface-main": "#FFFFFF",
        "surface-container-low": "#eff3ff",
        "surface-dim": "#d6dae6",
        "border-subtle": "#E5E7EB",
        "error-container": "#ffdad6",
        "inverse-on-surface": "#ecf1fd",
        "surface-alt-card": "#EFEFF6",
        "secondary-fixed": "#ffdcbd",
        "inverse-surface": "#2c3139",
        "on-primary-fixed-variant": "#003cad",
        "surface-container-highest": "#dee2ee",
        "on-primary-fixed": "#00164d",
        "tertiary": "#3d3a6f",
        "on-surface-variant": "#616670",
        "background": "#f9f9ff",
        "on-tertiary-fixed-variant": "#434176",
        "secondary": "#ED9010",
        "on-secondary-container": "#673b00",
        "surface-container-lowest": "#ffffff",
        "on-primary-container": "#c0cdff",
        "on-tertiary-fixed": "#171348",
        "primary-fixed-dim": "#b5c4ff",
        "secondary-container": "#fd9d22",
        "on-secondary-fixed-variant": "#693c00",
        "surface-variant": "#dee2ee",
        "tertiary-container": "#545288",
        "primary-fixed": "#dce1ff",
        "accent-gold-warning": "#FCD576",
        "amber-accent": "#ED9010",
        "on-surface": "#171c24",
        "surface-alt-ice": "#F5F8FE",
        "primary": "#1E4EC4",
        "accent-amber": "#ED9010"
      },
      "borderRadius": {
        "DEFAULT": "0.125rem",
        "lg": "0.25rem",
        "xl": "0.5rem",
        "full": "0.75rem"
      },
      "spacing": {
        "gutter": "1.5rem",
        "space-xs": "0.25rem",
        "gutter-lg": "2rem",
        "margin-md": "3rem",
        "margin-lg": "5rem",
        "space-2xl": "4rem",
        "space-md": "1rem",
        "gutter-sm": "1rem",
        "space-lg": "1.5rem",
        "margin": "1.5rem",
        "space-sm": "0.5rem",
        "space-xl": "2.5rem"
      },
      "fontFamily": {
        "headline-xl-mobile": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "label-sm": [
          "Roboto Flex",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "display-stat": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "body-sm": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "display-stat-mobile": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "body-lg": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "headline-lg": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "label-eyebrow": [
          "Roboto Flex",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "body-md": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "headline-sm": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "label-md": [
          "Roboto Flex",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "headline-lg-mobile": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "headline-md": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ],
        "headline-xl": [
          "Plus Jakarta Sans",
          "ui-sans-serif",
          "system-ui",
          "-apple-system",
          "Segoe UI",
          "Arial",
          "sans-serif"
        ]
      },
      "fontSize": {
        "headline-xl-mobile": [
          "34px",
          {
            "lineHeight": "42px",
            "letterSpacing": "-0.01em",
            "fontWeight": "700"
          }
        ],
        "label-sm": [
          "12px",
          {
            "lineHeight": "16px",
            "fontWeight": "500"
          }
        ],
        "display-stat": [
          "64px",
          {
            "lineHeight": "72px",
            "letterSpacing": "-0.02em",
            "fontWeight": "700"
          }
        ],
        "body-sm": [
          "14px",
          {
            "lineHeight": "22px",
            "fontWeight": "400"
          }
        ],
        "display-stat-mobile": [
          "44px",
          {
            "lineHeight": "52px",
            "letterSpacing": "-0.01em",
            "fontWeight": "700"
          }
        ],
        "body-lg": [
          "18px",
          {
            "lineHeight": "28px",
            "fontWeight": "400"
          }
        ],
        "headline-lg": [
          "36px",
          {
            "lineHeight": "44px",
            "letterSpacing": "-0.015em",
            "fontWeight": "700"
          }
        ],
        "label-eyebrow": [
          "12px",
          {
            "lineHeight": "16px",
            "letterSpacing": "0.08em",
            "fontWeight": "600"
          }
        ],
        "body-md": [
          "16px",
          {
            "lineHeight": "26px",
            "fontWeight": "400"
          }
        ],
        "headline-sm": [
          "20px",
          {
            "lineHeight": "28px",
            "fontWeight": "600"
          }
        ],
        "label-md": [
          "14px",
          {
            "lineHeight": "20px",
            "fontWeight": "500"
          }
        ],
        "headline-lg-mobile": [
          "28px",
          {
            "lineHeight": "36px",
            "fontWeight": "600"
          }
        ],
        "headline-md": [
          "24px",
          {
            "lineHeight": "32px",
            "letterSpacing": "-0.01em",
            "fontWeight": "600"
          }
        ],
        "headline-xl": [
          "48px",
          {
            "lineHeight": "56px",
            "letterSpacing": "-0.02em",
            "fontWeight": "700"
          }
        ]
      }
    }
  },
  "plugins": [require('@tailwindcss/forms'), require('@tailwindcss/container-queries')]
};
