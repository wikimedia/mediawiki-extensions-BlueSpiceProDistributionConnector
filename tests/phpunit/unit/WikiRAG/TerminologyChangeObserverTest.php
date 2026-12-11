<?php

namespace BlueSpice\ProDistributionConnector\Tests\Unit\WikiRAG;

use BlueSpice\ProDistributionConnector\WikiRAG\TerminologyChangeObserver;
use MediaWiki\Extension\WikiRAG\Scheduler;
use MediaWiki\HookContainer\HookContainer;
use MediaWiki\Page\WikiPage;
use MediaWiki\Title\Title;
use PHPUnit\Framework\TestCase;

/**
 * @covers \BlueSpice\ProDistributionConnector\WikiRAG\TerminologyChangeObserver
 */
class TerminologyChangeObserverTest extends TestCase {

	/** @var mixed */
	private $originalLingoPage;

	protected function setUp(): void {
		parent::setUp();
		$this->originalLingoPage = $GLOBALS['wgexLingoPage'] ?? null;
		$GLOBALS['wgexLingoPage'] = 'Terminology page';
	}

	protected function tearDown(): void {
		$GLOBALS['wgexLingoPage'] = $this->originalLingoPage;
		parent::tearDown();
	}

	/**
	 * @covers \BlueSpice\ProDistributionConnector\WikiRAG\TerminologyChangeObserver::__construct
	 */
	public function testConstructRegistersHookOnly(): void {
		$hookContainer = $this->createMock( HookContainer::class );
		$hookContainer->expects( $this->once() )
			->method( 'register' )
			->with( 'PageSaveComplete', $this->isType( 'array' ) );

		// The global is not read on construction: changing it afterwards takes effect
		$observer = new TerminologyChangeObserver( $hookContainer );
		$GLOBALS['wgexLingoPage'] = 'Other page';
		$scheduler = $this->createMock( Scheduler::class );
		$scheduler->expects( $this->once() )->method( 'scheduleContextProvider' )->with( 'terminology' );
		$observer->setScheduler( $scheduler );

		$this->save( $observer, 'Other_page' );
	}

	/**
	 * @covers \BlueSpice\ProDistributionConnector\WikiRAG\TerminologyChangeObserver::onPageSaveComplete
	 * @dataProvider provideOnPageSaveComplete
	 */
	public function testOnPageSaveComplete( string $savedPage, int $expectedSchedules ): void {
		$observer = new TerminologyChangeObserver( $this->createMock( HookContainer::class ) );
		$scheduler = $this->createMock( Scheduler::class );
		$scheduler->expects( $this->exactly( $expectedSchedules ) )
			->method( 'scheduleContextProvider' )
			->with( 'terminology' );
		$observer->setScheduler( $scheduler );

		$this->save( $observer, $savedPage );
	}

	public static function provideOnPageSaveComplete(): array {
		return [
			'terminology page' => [ 'Terminology_page', 1 ],
			'other page' => [ 'Some_page', 0 ],
		];
	}

	/**
	 * @param TerminologyChangeObserver $observer
	 * @param string $prefixedDBkey
	 */
	private function save( TerminologyChangeObserver $observer, string $prefixedDBkey ): void {
		$title = $this->createMock( Title::class );
		$title->method( 'getPrefixedDBkey' )->willReturn( $prefixedDBkey );
		$wikiPage = $this->createMock( WikiPage::class );
		$wikiPage->method( 'getTitle' )->willReturn( $title );

		$observer->onPageSaveComplete( $wikiPage, null, '', 0, null, null );
	}
}
