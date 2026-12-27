<?php

namespace OCA\OrchestraScoresManager;

/**
 * @psalm-type OrchestraScoresManagerScoreBookInfo = array{
 *     id: int,
 *     index: int
 * }
 * @psalm-type OrchestraScoresManagerScore = array{
 *     id: int,
 *     title: string,
 *     titlesShort: list<string>|null,
 *     composer: string|null,
 *     arranger: string|null,
 *     publisher: string|null,
 *     year: int|null,
 *     difficulty: float|null,
 *     medleyContents: list<string>|null,
 *     defects: string|null,
 *     physicalCopiesStatus: string|null,
 *     digitalStatus: string|null,
 *     gemaIds: list<string>|null,
 *     duration: int|null,
 *     tags: list<string>|null,
 *     scoreBook: OrchestraScoresManagerScoreBookInfo|null,
 *     viaScoreBook?: true
 * }
 * @psalm-type OrchestraScoresManagerScoreIndexed = array{
 *     id: int,
 *     title: string,
 *     titlesShort: list<string>|null,
 *     composer: string|null,
 *     arranger: string|null,
 *     publisher: string|null,
 *     year: int|null,
 *     difficulty: float|null,
 *     medleyContents: list<string>|null,
 *     defects: string|null,
 *     physicalCopiesStatus: string|null,
 *     digitalStatus: string|null,
 *     gemaIds: list<string>|null,
 *     duration: int|null,
 *     tags: list<string>|null,
 *     scoreBook: OrchestraScoresManagerScoreBookInfo|null,
 *     viaScoreBook?: true,
 *     index: int
 * }
 * @psalm-type OrchestraScoresManagerScoreBook = array{
 *     id: int,
 *     title: string,
 *     titleShort: string|null,
 *     composer: string|null,
 *     arranger: string|null,
 *     editor: string|null,
 *     publisher: string|null,
 *     year: int|null,
 *     difficulty: float|null,
 *     defects: string|null,
 *     physicalCopiesStatus: string|null,
 *     tags: list<string>|null,
 *     scoreCount: int
 * }
 * @psalm-type OrchestraScoresManagerScoreBookIndexed = array{
 *     id: int,
 *     title: string,
 *     titleShort: string|null,
 *     composer: string|null,
 *     arranger: string|null,
 *     editor: string|null,
 *     publisher: string|null,
 *     year: int|null,
 *     difficulty: float|null,
 *     defects: string|null,
 *     physicalCopiesStatus: string|null,
 *     tags: list<string>|null,
 *     scoreCount: int,
 *     index: int
 * }
 * @psalm-type OrchestraScoresManagerTag = array{
 *     id: int,
 *     name: string
 * }
 * @psalm-type OrchestraScoresManagerCommentAuthor = array{
 *     userId: string,
 *     displayName: string|null
 * }
 * @psalm-type OrchestraScoresManagerComment = array{
 *     id: int,
 *     content: string,
 *     creationDate: int,
 *     author: OrchestraScoresManagerCommentAuthor,
 *     scoreId: int
 * }
 * @psalm-type OrchestraScoresManagerScoreAudio = array{
 *     id: int,
 *     scoreId: int,
 *     provider: string|null,
 *     providerId: string|null,
 *     link: string|null,
 *     comment: string|null
 * }
 * @psalm-type OrchestraScoresManagerConductorsScore = array{
 *     id: int,
 *     scoreId: int,
 *     type: 'full'|'condensed',
 *     description: string|null
 * }
 * @psalm-type OrchestraScoresManagerClef = array{
 *     id: int,
 *     sign: string,
 *     line: int|null,
 *     octave: int,
 *     title: string|null
 * }
 * @psalm-type OrchestraScoresManagerClefInput = array{id: int}|array{
 *      sign: string,
 *      line: int|null,
 *      octave: int,
 *      title: string|null
 *  }
 * @psalm-type OrchestraScoresManagerTransposition = array{
 *     diatonic: int,
 *     chromatic: int,
 *     octave: int
 *  }
 * @psalm-type OrchestraScoresManagerNotationPreset = array{
 *     id: int,
 *     clefId: int,
 *     transposition: OrchestraScoresManagerTransposition,
 *     title: string,
 *     description: string|null
 * }
 * @psalm-type OrchestraScoresManagerPart = array{
 *     id: int,
 *     scoreId: int,
 *     title: string,
 *     description: string|null
 * }
 * @psalm-type OrchestraScoresManagerPartVariant = array{
 *     id: int,
 *     partId: int,
 *     clefId: int,
 *     transposition: OrchestraScoresManagerTransposition,
 *     notationPresetId: int|null,
 *     description: string|null
 * }
 * @psalm-type OrchestraScoresManagerPartVariantDraft = array{
 *     notationPresetId?: int|null,
 *     clef?: OrchestraScoresManagerClef|null,
 *     transposition?: OrchestraScoresManagerTransposition|null,
 *     description?: string|null
 * }
 * @psalm-type OrchestraScoresManagerPartWithVariants = array{
 *     part: OrchestraScoresManagerPart,
 *     variants: list<OrchestraScoresManagerPartVariant>
 * }
 * @psalm-type OrchestraScoresManagerPartComposition = OrchestraScoresManagerPartWithVariants
 * @psalm-type OrchestraScoresManagerFolderCollectionVersion = array{
 *     id: int,
 *     folderCollectionId: int,
 *     validFrom: string,
 *     validTo: string|null
 * }
 * @psalm-type OrchestraScoresManagerFolderCollection = array{
 *     id: int,
 *     title: string,
 *     description: string|null,
 *     collectionType: 'alphabetical'|'indexed',
 *     activeVersionId: int|null,
 *     scoreCount: int
 * }
 * @psalm-type OrchestraScoresManagerFolderCollectionScore = array{
 *     folderCollection: OrchestraScoresManagerFolderCollection,
 *     version: OrchestraScoresManagerFolderCollectionVersion,
 *     index: int|null,
 *     viaScoreBookId: int|null
 * }
 * @psalm-type OrchestraScoresManagerFolderCollectionScoreBook = array{
 *     folderCollection: OrchestraScoresManagerFolderCollection,
 *     version: OrchestraScoresManagerFolderCollectionVersion,
 *     index: int|null
 * }
 * @psalm-type OrchestraScoresManagerSetlistTemplateHeaderInfo = array{
 *     entries: list<'date'|'startTime'|'endTime'|'playDuration'|'breaksDuration'|'overallDuration'|'folderCollection'>,
 *     layout: 'table'|'subtitle'
 * }
 * @psalm-type OrchestraScoresManagerSetlistTemplateFontSizes = array{
 *     title?: float,
 *     subtitle?: float,
 *     colorLegend?: float,
 *     columnTitle?: float,
 *     scoreRow?: float,
 *     breakRow?: float
 * }
 * @psalm-type OrchestraScoresManagerSetlistTemplateRule = array{
 *     id: string,
 *     order: int,
 *     label?: string|null,
 *     expression: array<string,mixed>,
 *     backgroundColor?: string|null,
 *     cellPadding?: float|null
 * }
 * @psalm-type OrchestraScoresManagerSetlistTemplateCreate = array{
 *     name: string,
 *     description?: string|null,
 *     headerInfo: OrchestraScoresManagerSetlistTemplateHeaderInfo,
 *     fontSizes?: OrchestraScoresManagerSetlistTemplateFontSizes|null,
 *     margin: float,
 *     cellPadding: float,
 *     rules: list<OrchestraScoresManagerSetlistTemplateRule>
 * }
 * @psalm-type OrchestraScoresManagerSetlistTemplatePatch = array{
 *     name?: string,
 *     description?: string|null,
 *     headerInfo?: OrchestraScoresManagerSetlistTemplateHeaderInfo,
 *     fontSizes?: OrchestraScoresManagerSetlistTemplateFontSizes|null,
 *     margin?: float,
 *     cellPadding?: float,
 *     rules?: list<OrchestraScoresManagerSetlistTemplateRule>
 * }
 * @psalm-type OrchestraScoresManagerSetlistTemplate = array{
 *     id: int,
 *     name: string,
 *     description: string|null,
 *     headerInfo: OrchestraScoresManagerSetlistTemplateHeaderInfo,
 *     fontSizes: OrchestraScoresManagerSetlistTemplateFontSizes|null,
 *     margin: float,
 *     cellPadding: float,
 *     rules: list<OrchestraScoresManagerSetlistTemplateRule>,
 *     createdBy: string,
 *     createdAt: string,
 *     updatedAt: string
 * }
 * @psalm-type OrchestraScoresManagerSetlist = array{
 *     id: int,
 *     title: string,
 *     description: string|null,
 *     startDateTime: string|null,
 *     duration: int|null,
 *     defaultModerationDuration: int|null,
 *     folderCollectionVersionId: int|null,
 *     defaultTemplateId: int|null,
 *     isDraft: bool,
 *     isPublished: bool
 * }
 * @psalm-type OrchestraScoresManagerSetlistPage = array{
 *     setlists: list<OrchestraScoresManagerSetlist>,
 *     pagination: array{nextCursor: string|null, total: int}
 * }
 * @psalm-type OrchestraScoresManagerSetlistEntry = array{
 *     id: int,
 *     setlistId: int,
 *     index: int,
 *     comment: string|null,
 *     moderationDuration: int|null,
 *     breakDuration: int|null,
 *     scoreId: int|null
 * }
 * @psalm-type OrchestraScoresManagerUserSetlistSettings = array{
 *     defaultModerationTime: int|null,
 *     defaultFolderCollectionId: int|null
 * }
 * @psalm-suppress UnusedClass - Used for OpenAPI response type definitions
 */
class ResponseDefinitions {
}
