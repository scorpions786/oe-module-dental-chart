<?php

namespace OpenEMR\Modules\DentalChart;

use OpenEMR\Core\OEGlobalsBag;
use OpenEMR\Menu\PatientMenuEvent;
use stdClass;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class Bootstrap
{
    public const MODULE_INSTALLATION_PATH = '/interface/modules/custom_modules/oe-module-dental-chart';
    public const MODULE_NAME = 'oe-module-dental-chart';

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher
    ) {
    }

    public function subscribeToEvents(): void
    {
        $this->eventDispatcher->addListener(PatientMenuEvent::MENU_UPDATE, $this->addPatientMenuItem(...));
    }

    public function addPatientMenuItem(PatientMenuEvent $event): PatientMenuEvent
    {
        $menu = $event->getMenu();

        $menuItem = new stdClass();
        $menuItem->label = xl('Dental Chart');
        $menuItem->url = OEGlobalsBag::getInstance()->getWebRoot()
            . self::MODULE_INSTALLATION_PATH . '/public/index.php';
        $menuItem->menu_id = 'mod_dental_chart';
        $menuItem->target = 'mod';
        $menuItem->acl_req = ['patients', 'med'];

        $menu[] = $menuItem;
        $event->setMenu($menu);

        return $event;
    }
}
