<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use SoapServer;
use App\Soap\CourierService;

final class CourierSoapController
{
    public function __invoke(Request $request)
    {
        $server = new SoapServer(null, ['uri' => 'urn:fake-courier']);
        $server->setObject(new CourierService());

        ob_start();                                        // SoapServer piše odgovor na izlaz
        $server->handle($request->getContent());

        return response(ob_get_clean(), 200, ['Content-Type' => 'text/xml; charset=utf-8']);
    }
}
