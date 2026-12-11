# Portal design reference

Use the existing shared Bootstrap assets and theme switcher. Keep branding, colors, and spacing consistent across roles. This stylesheet is scoped to student pages; coordinate with the group before moving shared rules to the common stylesheet.

- Use Bootstrap theme variables rather than fixed white or black backgrounds.
- Use a role navigation bar with a subtle primary active state and aria-current.
- Use h1 page titles, h2 section headings, consistent card borders, and restrained shadows.
- Use row g-3 for cards, p-3 or p-4 for inner spacing, mb-4 between major sections.
- Use primary buttons for the main action and outline buttons for secondary actions.
- Use short, readable labels, text plus color for status, and keyboard-visible focus.
- Use the existing local assets and consistent stroke-based SVG icons; decorative icons should be aria-hidden.
- Test narrow screens, both themes, keyboard navigation and empty/error states.
- Keep server authorization and validation separate from visual state.

The student dashboard is a reference for layout; teacher/admin metrics must come from their own role-authorized data. No shared files were changed in this pass.
