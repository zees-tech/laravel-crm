<?php

namespace Blueraiz\Installer\Listeners;

class Installer
{
    /**
     * After Blueraiz is successfully installed.
     *
     * The upstream project reported the installing admin's name, email and domain to a remote
     * update server here. Blueraiz sends nothing off the server; the listener is kept as an
     * extension point for the `blueraiz.installed` event.
     *
     * @return void
     */
    public function installed() {}
}
