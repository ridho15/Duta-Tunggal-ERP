// Minimal Tailwind configuration to ensure content paths include Blade and Livewire
// Project uses ESM (see package.json "type": "module") so export default is used.
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{js,vue,ts,jsx,tsx}',
        './resources/css/**/*.css',
        './app/Http/Livewire/**/*.php',
        './vendor/filament/**/*.php',
        './vendor/filament/**/*.blade.php',
    ],
    theme: {
        extend: {},
    },
    plugins: [],
};
