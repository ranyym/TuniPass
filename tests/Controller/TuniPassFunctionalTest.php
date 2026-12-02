<?php

namespace App\Tests\Controller;

use App\Entity\Event;
use App\Entity\Order;
use App\Entity\TypeTicket;
use App\Entity\User;
use App\Enum\CmdStatut;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class TuniPassFunctionalTest extends WebTestCase
{
    public function testPublicCatalogAndEventDetail(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'TuniPass');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $events = $em->getRepository(Event::class)->findAll();
        $this->assertNotEmpty($events);
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        foreach ($events as $ev) {
            $this->assertNotEmpty($ev->getAffiche(), 'Chaque événement doit avoir une affiche.');
            $this->assertFileExists($projectDir . '/public/uploads/events/' . $ev->getAffiche());
        }
        $event = $events[0];

        $client->request('GET', '/evenement/' . $event->getId());
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', $event->getTitre());
    }

    public function testAccessControlForAnonymousAndClientUsers(): void
    {
        $client = static::createClient();

        $client->request('GET', '/admin');
        $this->assertResponseRedirects('/connexion');

        $client->request('GET', '/commandes');
        $this->assertResponseRedirects('/connexion');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $clientUser = $em->getRepository(User::class)->findOneBy(['email' => 'ranim@TuniPass.tn']);
        $this->assertNotNull($clientUser);

        $client->loginUser($clientUser);
        $client->request('GET', '/commandes');
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/admin');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminCanAccessDashboard(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $adminUser = $em->getRepository(User::class)->findOneBy(['email' => 'admin@TuniPass.tn']);
        $this->assertNotNull($adminUser);

        $client->loginUser($adminUser);
        $client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Tableau de bord');
    }

    public function testClientCannotAccessAnotherUsersOrder(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $salma = $em->getRepository(User::class)->findOneBy(['email' => 'salma@TuniPass.tn']);
        $tassnim = $em->getRepository(User::class)->findOneBy(['email' => 'tassnim@TuniPass.tn']);
        $this->assertNotNull($salma);
        $this->assertNotNull($tassnim);

        $tassnimOrder = $em->getRepository(Order::class)->findOneBy(['user' => $tassnim]);
        $this->assertNotNull($tassnimOrder);

        $client->loginUser($salma);
        $client->request('GET', '/commandes/' . $tassnimOrder->getId());
        $this->assertResponseStatusCodeSame(403);
    }

    public function testAddToCartCheckoutPdfAndCancelFlow(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $salma = $em->getRepository(User::class)->findOneBy(['email' => 'salma@TuniPass.tn']);
        $this->assertNotNull($salma);

        /** @var TypeTicket|null $typeTicket */
        $typeTicket = $em->getRepository(TypeTicket::class)->findOneBy(['nom' => 'Gradins Standard']);
        $this->assertNotNull($typeTicket);
        $initialSold = $typeTicket->getTotalVendu();

        $crawler = $client->request('GET', '/evenement/' . $typeTicket->getEvent()->getId());
        $this->assertResponseIsSuccessful();

        $form = $crawler->filter('form[action="/panier/ajouter/' . $typeTicket->getId() . '"]')->form([
            'quantity' => 2,
        ]);
        $client->submit($form);
        $this->assertResponseRedirects();

        $client->loginUser($salma);
        $crawler = $client->request('GET', '/panier');
        $this->assertResponseIsSuccessful();

        $checkoutForm = $crawler->filter('form[action="/panier/valider"]')->form();
        $client->submit($checkoutForm);
        $this->assertResponseRedirects();

        $crawler = $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Commande CMD-');

        $em->clear();
        $updatedType = $em->getRepository(TypeTicket::class)->find($typeTicket->getId());
        $this->assertSame($initialSold + 2, $updatedType->getTotalVendu());

        // Download order PDF
        $pdfLink = $crawler->filter('a[href$="/billets-pdf"]')->attr('href');
        $client->request('GET', $pdfLink);
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $client->getResponse()->getContent());

        // Cancel order and confirm stock is restored
        $cancelForm = $crawler->filter('form[action$="/annuler"]')->form();
        $client->submit($cancelForm);
        $this->assertResponseRedirects();

        $em->clear();
        $restoredType = $em->getRepository(TypeTicket::class)->find($typeTicket->getId());
        $this->assertSame($initialSold, $restoredType->getTotalVendu());

        $latestOrder = $em->getRepository(Order::class)->findOneBy(['user' => $salma], ['id' => 'DESC']);
        $this->assertSame(CmdStatut::ANNULE, $latestOrder->getStatut());
    }
}
