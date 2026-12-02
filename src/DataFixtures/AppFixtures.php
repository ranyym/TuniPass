<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\Order;
use App\Entity\Ticket;
use App\Entity\TypeTicket;
use App\Entity\User;
use App\Entity\Venue;
use App\Entity\Zone;
use App\Enum\CmdStatut;
use App\Enum\EventStatut;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = (new User())
            ->setEmail('admin@TuniPass.tn')
            ->setNom('Ferjaoui')
            ->setPrenom('Ranim')
            ->setTelephone('+216 20 100 200')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'Admin123!'));
        $manager->persist($admin);

        $client1 = (new User())
            ->setEmail('ranim@TuniPass.tn')
            ->setNom('Ferjaoui')
            ->setPrenom('Ranim')
            ->setTelephone('+216 21 111 111')
            ->setRoles(['ROLE_CLIENT']);
        $client1->setPassword($this->passwordHasher->hashPassword($client1, 'Client123!'));
        $manager->persist($client1);

        $client2 = (new User())
            ->setEmail('tassnim@TuniPass.tn')
            ->setNom('Bes Laroussy')
            ->setPrenom('Tassnim')
            ->setTelephone('+216 22 222 222')
            ->setRoles(['ROLE_CLIENT']);
        $client2->setPassword($this->passwordHasher->hashPassword($client2, 'Client123!'));
        $manager->persist($client2);

        $client3 = (new User())
            ->setEmail('salma@TuniPass.tn')
            ->setNom('Be Youssef')
            ->setPrenom('Salma')
            ->setTelephone('+216 23 333 333')
            ->setRoles(['ROLE_CLIENT']);
        $client3->setPassword($this->passwordHasher->hashPassword($client3, 'Client123!'));
        $manager->persist($client3);

        $catConcert = (new Category())->setNom('Concert')->setDescription('Concerts live, festivals musicaux et soirées symphoniques.');
        $catConf = (new Category())->setNom('Conférence')->setDescription('Conférences tech, business, IA et cybersécurité.');
        $catSport = (new Category())->setNom('Sport')->setDescription('Compétitions sportives, tournois et matchs officiels.');
        $catForm = (new Category())->setNom('Formation')->setDescription('Ateliers pratiques, bootcamps et masterclasses.');

        foreach ([$catConcert, $catConf, $catSport, $catForm] as $cat) {
            $manager->persist($cat);
        }

        $venueCarthage = (new Venue())
            ->setNom('Théâtre Romain de Carthage')
            ->setAdresse('Rue de l\'Amphithéâtre')
            ->setVille('Carthage')
            ->setCapaciteMax(5000);
        $zoneCarthageGradins = (new Zone())->setNom('Gradins')->setCapacite(3500)->setVenue($venueCarthage);
        $zoneCarthageVip = (new Zone())->setNom('Orchestre VIP')->setCapacite(1500)->setVenue($venueCarthage);

        $venueCongres = (new Venue())
            ->setNom('Palais des Congrès')
            ->setAdresse('Avenue Mohamed V')
            ->setVille('Tunis')
            ->setCapaciteMax(1200);
        $zoneCongresPleniere = (new Zone())->setNom('Salle Plénière')->setCapacite(900)->setVenue($venueCongres);
        $zoneCongresBalcon = (new Zone())->setNom('Balcon VIP')->setCapacite(300)->setVenue($venueCongres);

        $venueSousse = (new Venue())
            ->setNom('Complexe Culturel de Sousse')
            ->setAdresse('Boulevard du 14 Janvier')
            ->setVille('Sousse')
            ->setCapaciteMax(800);
        $zoneSousseStd = (new Zone())->setNom('Salle Principale')->setCapacite(600)->setVenue($venueSousse);
        $zoneSousseVip = (new Zone())->setNom('Carré Or')->setCapacite(200)->setVenue($venueSousse);

        foreach ([
            $venueCarthage, $zoneCarthageGradins, $zoneCarthageVip,
            $venueCongres, $zoneCongresPleniere, $zoneCongresBalcon,
            $venueSousse, $zoneSousseStd, $zoneSousseVip,
        ] as $entity) {
            $manager->persist($entity);
        }

        $eventsData = [
            [
                'titre' => 'Nuit Symphonique de Carthage',
                'description' => 'Un concert exceptionnel réunissant l\'Orchestre Symphonique Tunisien sous les étoiles de Carthage.',
                'date' => new \DateTime('+20 days 20:30'),
                'affiche' => 'carthage-symphonique.jpg',
                'category' => $catConcert,
                'venue' => $venueCarthage,
                'statut' => EventStatut::EN_COURS,
                'tickets' => [
                    ['nom' => 'Gradins Standard', 'prix' => '45.00', 'qte' => 500, 'zone' => $zoneCarthageGradins],
                    ['nom' => 'Orchestre VIP', 'prix' => '120.00', 'qte' => 150, 'zone' => $zoneCarthageVip],
                ],
            ],
            [
                'titre' => 'TEK-UP CyberSec & Cloud Summit',
                'description' => 'Conférence dédiée au développement d\'applications sécurisées, DevSecOps, OWASP et Symfony.',
                'date' => new \DateTime('+12 days 09:00'),
                'affiche' => 'cybersec-summit.jpg',
                'category' => $catConf,
                'venue' => $venueCongres,
                'statut' => EventStatut::EN_COURS,
                'tickets' => [
                    ['nom' => 'Pass Étudiant / Dev', 'prix' => '25.00', 'qte' => 400, 'zone' => $zoneCongresPleniere],
                    ['nom' => 'Pass VIP Networking', 'prix' => '80.00', 'qte' => 100, 'zone' => $zoneCongresBalcon],
                ],
            ],
            [
                'titre' => 'Bootcamp Symfony 7 & Doctrine',
                'description' => 'Atelier intensif d\'une journée sur la création d\'applications web sécurisées en PHP 8 et Symfony 7.',
                'date' => new \DateTime('+18 days 09:30'),
                'affiche' => 'bootcamp-symfony.jpg',
                'category' => $catForm,
                'venue' => $venueSousse,
                'statut' => EventStatut::EN_COURS,
                'tickets' => [
                    ['nom' => 'Accès Atelier', 'prix' => '60.00', 'qte' => 80, 'zone' => $zoneSousseStd],
                    ['nom' => 'Accès + Mentorat', 'prix' => '110.00', 'qte' => 30, 'zone' => $zoneSousseVip],
                ],
            ],
            [
                'titre' => 'Festival Jazz & Soul Méditerranée',
                'description' => 'Trois heures de jazz contemporain et soul avec des artistes internationaux sur la scène de Carthage.',
                'date' => new \DateTime('+35 days 21:00'),
                'affiche' => 'jazz-mediterranee.jpg',
                'category' => $catConcert,
                'venue' => $venueCarthage,
                'statut' => EventStatut::EN_COURS,
                'tickets' => [
                    ['nom' => 'Gradins', 'prix' => '55.00', 'qte' => 600, 'zone' => $zoneCarthageGradins],
                    ['nom' => 'VIP Front Stage', 'prix' => '140.00', 'qte' => 120, 'zone' => $zoneCarthageVip],
                ],
            ],
            [
                'titre' => 'Tournoi National E-Sport & Gaming',
                'description' => 'Finales nationales de compétitions E-Sport avec retransmission sur écran géant et espace exposants.',
                'date' => new \DateTime('+25 days 14:00'),
                'affiche' => 'esport-gaming.jpg',
                'category' => $catSport,
                'venue' => $venueCongres,
                'statut' => EventStatut::EN_COURS,
                'tickets' => [
                    ['nom' => 'Tribune Supporter', 'prix' => '20.00', 'qte' => 500, 'zone' => $zoneCongresPleniere],
                    ['nom' => 'Loge VIP', 'prix' => '65.00', 'qte' => 80, 'zone' => $zoneCongresBalcon],
                ],
            ],
            [
                'titre' => 'Forum IA & Innovation Digitale',
                'description' => 'Rencontre annuelle des acteurs de l\'intelligence artificielle, startups et chercheurs en Tunisie.',
                'date' => new \DateTime('+45 days 09:00'),
                'affiche' => 'forum-ia.svg',
                'category' => $catConf,
                'venue' => $venueSousse,
                'statut' => EventStatut::REPORTE,
                'tickets' => [
                    ['nom' => 'Entrée Standard', 'prix' => '35.00', 'qte' => 250, 'zone' => $zoneSousseStd],
                ],
            ],
            [
                'titre' => 'Soirée Électro & Lumières (Édition Passée)',
                'description' => 'Événement clôturé ayant réuni plus de 400 participants autour de performances audiovisuelles.',
                'date' => new \DateTime('-10 days 21:00'),
                'affiche' => 'soiree-electro.jpg',
                'category' => $catConcert,
                'venue' => $venueSousse,
                'statut' => EventStatut::TERMINE,
                'tickets' => [
                    ['nom' => 'Entrée Générale', 'prix' => '40.00', 'qte' => 300, 'zone' => $zoneSousseStd],
                ],
            ],
        ];

        $createdTicketTypes = [];
        foreach ($eventsData as $data) {
            $event = (new Event())
                ->setTitre($data['titre'])
                ->setDescription($data['description'])
                ->setDate($data['date'])
                ->setAffiche($data['affiche'])
                ->setCategory($data['category'])
                ->setVenue($data['venue'])
                ->setStatut($data['statut']);
            $manager->persist($event);

            foreach ($data['tickets'] as $tData) {
                $tt = (new TypeTicket())
                    ->setNom($tData['nom'])
                    ->setPrix($tData['prix'])
                    ->setQuantiteTotale($tData['qte'])
                    ->setEvent($event)
                    ->setZone($tData['zone']);
                $manager->persist($tt);
                $createdTicketTypes[] = $tt;
            }
        }

        $sampleOrders = [
            ['user' => $client1, 'tt' => $createdTicketTypes[0], 'qty' => 2, 'statut' => CmdStatut::PAYE, 'date' => '-5 days'],
            ['user' => $client2, 'tt' => $createdTicketTypes[1], 'qty' => 1, 'statut' => CmdStatut::PAYE, 'date' => '-3 days'],
            ['user' => $client3, 'tt' => $createdTicketTypes[2], 'qty' => 3, 'statut' => CmdStatut::PAYE, 'date' => '-2 days'],
            ['user' => $client1, 'tt' => $createdTicketTypes[4], 'qty' => 2, 'statut' => CmdStatut::EN_ATTENTE, 'date' => '-1 days'],
            ['user' => $client2, 'tt' => $createdTicketTypes[8], 'qty' => 2, 'statut' => CmdStatut::PAYE, 'date' => '-15 days'],
        ];

        foreach ($sampleOrders as $sample) {
            /** @var TypeTicket $tt */
            $tt = $sample['tt'];
            $order = (new Order())
                ->setUser($sample['user'])
                ->setDateCommande(new \DateTimeImmutable($sample['date']))
                ->setStatut($sample['statut']);

            $start = $tt->getTotalVendu() + 1;
            for ($i = 0; $i < $sample['qty']; ++$i) {
                $ticket = (new Ticket())
                    ->setTypeTicket($tt)
                    ->setPrixUnitaire((string) $tt->getPrix())
                    ->setNumPlace(sprintf('PLC-%03d', $start + $i));
                $order->addTicket($ticket);
            }
            $tt->incrementerTotalVendu($sample['qty']);
            $order->calculerTotal();
            $manager->persist($order);
        }

        $manager->flush();
    }
}
