import './bootstrap';
import editorPlano from './editor-plano';

// Alpine.js lo provee Livewire a través de @livewireScripts.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('editorPlano', editorPlano);
});
